<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\PurchaseOrder;
use App\Models\Rfq;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportController extends Controller
{
    /**
     * Resolve a KRA PIN from an entity (supports both ->company->kra_pin and ->kra_pin).
     */
    private function resolveKraPin($entity): string
    {
        if (! $entity) {
            return 'N/A';
        }

        return data_get($entity, 'company.kra_pin')
            ?? data_get($entity, 'kra_pin')
            ?? 'N/A';
    }

    /**
     * Compute net amount and VAT breakdown from a gross amount and VAT rate.
     *
     * @return array{net: string, vat: string, gross: string, rate: string}
     */
    private function calculateVatBreakdown(float $grossAmount, float $vatRate = 16.00): array
    {
        $divisor = 1 + ($vatRate / 100);
        $net = round($grossAmount / $divisor, 2);
        $vat = round($grossAmount - $net, 2);

        return [
            'net' => number_format($net, 2, '.', ''),
            'vat' => number_format($vat, 2, '.', ''),
            'gross' => number_format($grossAmount, 2, '.', ''),
            'rate' => number_format($vatRate, 2, '.', ''),
        ];
    }

    /**
     * Export filtered RFQs to CSV.
     */
    public function exportRfqs(Request $request): StreamedResponse
    {
        $filters = $request->only(['search', 'category', 'status']);

        $rfqs = Rfq::with(['buyer', 'items', 'bids'])
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%")
                        ->orWhereHas('buyer', fn ($b) => $b->where('company_name', 'like', "%{$search}%"))
                        ->orWhereHas('items', fn ($i) => $i->where('item_name', 'like', "%{$search}%"));
                });
            })
            ->when($filters['category'] ?? null, fn ($q, $cat) => $q->where('category', $cat))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->latest()
            ->get();

        $filename = 'procureflow-rfqs-vat-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($rfqs) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'RFQ ID',
                'Title',
                'Category',
                'Buyer Organization',
                'Buyer KRA PIN',
                'Est. Net Amount (KES)',
                'Est. VAT 16% (KES)',
                'Est. Gross Budget (KES)',
                'Line Items Count',
                'Bids Received',
                'Status',
                'Deadline',
                'Created At',
            ]);

            foreach ($rfqs as $rfq) {
                $breakdown = $this->calculateVatBreakdown((float) $rfq->budget, 16.00);

                fputcsv($handle, [
                    'RFQ-' . $rfq->id,
                    $rfq->title,
                    $rfq->category,
                    $rfq->buyer?->company_name ?? 'N/A',
                    $this->resolveKraPin($rfq->buyer),
                    $breakdown['net'],
                    $breakdown['vat'],
                    $breakdown['gross'],
                    $rfq->items->count(),
                    $rfq->bids->count(),
                    strtoupper($rfq->status),
                    $rfq->deadline,
                    $rfq->created_at?->format('Y-m-d H:i'),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Export filtered Purchase Orders to CSV (VAT & eTIMS ready).
     */
    public function exportPurchaseOrders(Request $request): StreamedResponse
    {
        $filters = $request->only(['search', 'status']);

        $orders = PurchaseOrder::with(['rfq', 'buyer', 'supplier', 'payments'])
            ->when($filters['search'] ?? null, function ($query, $search) {
                $cleanId = preg_replace('/^PO-/i', '', trim($search));

                $query->where(function ($q) use ($search, $cleanId) {
                    if ($cleanId !== '' && is_numeric($cleanId)) {
                        $q->where('id', (int) $cleanId);
                    }
                    $q->orWhereHas('rfq', fn ($r) => $r->where('title', 'like', "%{$search}%"))
                        ->orWhereHas('supplier', fn ($s) => $s->where('company_name', 'like', "%{$search}%"));
                });
            })
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->latest()
            ->get();

        $filename = 'procureflow-purchase-orders-vat-etims-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($orders) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'PO Number',
                'Invoice Number',
                'eTIMS Status',
                'eTIMS CU ID',
                'eTIMS CU Invoice No',
                'RFQ Reference',
                'Buyer Organization',
                'Buyer KRA PIN',
                'Supplier Organization',
                'Supplier KRA PIN',
                'Supplier M-Pesa Phone',
                'Net Amount (KES)',
                'VAT Rate (%)',
                'VAT Amount (KES)',
                'Gross Total (KES)',
                'PO Status',
                'M-Pesa Receipt',
                'Issued Date',
            ]);

            foreach ($orders as $po) {
                $vatRate = (float) ($po->vat_rate ?? 16.00);
                $grossTotal = (float) $po->total_amount;
                $breakdown = $this->calculateVatBreakdown($grossTotal, $vatRate);

                $netFormatted = $po->subtotal_amount !== null
                    ? number_format((float) $po->subtotal_amount, 2, '.', '')
                    : $breakdown['net'];

                $vatFormatted = $po->vat_amount !== null
                    ? number_format((float) $po->vat_amount, 2, '.', '')
                    : $breakdown['vat'];

                $latestReceipt = $po->payments->last()?->transaction_reference ?? 'Unpaid';

                fputcsv($handle, [
                    'PO-' . $po->id,
                    $po->invoice_number ?? ('INV-PO-' . str_pad((string) $po->id, 5, '0', STR_PAD_LEFT)),
                    strtoupper($po->etims_status ?? 'pending'),
                    $po->etims_cu_id ?? 'N/A',
                    $po->etims_cu_invoice_no ?? 'N/A',
                    $po->rfq?->title ?? 'N/A',
                    $po->buyer?->company_name ?? 'N/A',
                    $this->resolveKraPin($po->buyer),
                    $po->supplier?->company_name ?? 'N/A',
                    $this->resolveKraPin($po->supplier),
                    $po->supplier?->phone_number ?? 'N/A',
                    $netFormatted,
                    $breakdown['rate'],
                    $vatFormatted,
                    $breakdown['gross'],
                    strtoupper($po->status),
                    $latestReceipt,
                    $po->created_at?->format('Y-m-d H:i'),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Export M-Pesa Payment Audit Log to CSV (VAT & eTIMS reconciliation ready).
     */
    public function exportPayments(Request $request): StreamedResponse
    {
        $payments = Payment::with(['purchaseOrder.buyer', 'purchaseOrder.supplier', 'purchaseOrder.rfq'])
            ->latest()
            ->get();

        $filename = 'procureflow-mpesa-payments-vat-etims-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($payments) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Payment ID',
                'Transaction Reference',
                'PO Number',
                'Invoice Number',
                'eTIMS Status',
                'eTIMS CU Invoice No',
                'RFQ Title',
                'Buyer Organization',
                'Buyer KRA PIN',
                'Recipient Supplier',
                'Supplier KRA PIN',
                'M-Pesa Phone',
                'Net Amount (KES)',
                'VAT Amount (KES)',
                'Gross Amount (KES)',
                'Payment Status',
                'Transaction Timestamp',
            ]);

            foreach ($payments as $payment) {
                $po = $payment->purchaseOrder;
                $vatRate = (float) ($po?->vat_rate ?? 16.00);
                $grossAmount = (float) $payment->amount;
                $breakdown = $this->calculateVatBreakdown($grossAmount, $vatRate);

                fputcsv($handle, [
                    $payment->id,
                    $payment->transaction_reference ?? 'N/A',
                    'PO-' . $payment->purchase_order_id,
                    $po?->invoice_number ?? 'N/A',
                    strtoupper($po?->etims_status ?? 'pending'),
                    $po?->etims_cu_invoice_no ?? 'N/A',
                    $po?->rfq?->title ?? 'N/A',
                    $po?->buyer?->company_name ?? 'N/A',
                    $this->resolveKraPin($po?->buyer),
                    $po?->supplier?->company_name ?? 'N/A',
                    $this->resolveKraPin($po?->supplier),
                    $payment->phone_number,
                    $breakdown['net'],
                    $breakdown['vat'],
                    $breakdown['gross'],
                    strtoupper($payment->status),
                    $payment->created_at?->format('Y-m-d H:i:s'),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
