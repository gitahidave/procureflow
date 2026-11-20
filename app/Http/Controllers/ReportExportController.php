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
     * Export filtered RFQs to CSV.
     */
    public function exportRfqs(Request $request): StreamedResponse
    {
        $filters = $request->only(['search', 'category', 'status']);

        $rfqs = Rfq::with(['buyer:id,name,company_name', 'items', 'bids'])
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

        $filename = 'procureflow-rfqs-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($rfqs) {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM for clean Excel opening
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'RFQ ID',
                'Title',
                'Category',
                'Buyer Organization',
                'Est. Budget (KES)',
                'Line Items Count',
                'Bids Received',
                'Status',
                'Deadline',
                'Created At',
            ]);

            foreach ($rfqs as $rfq) {
                fputcsv($handle, [
                    'RFQ-' . $rfq->id,
                    $rfq->title,
                    $rfq->category,
                    $rfq->buyer?->company_name ?? 'N/A',
                    number_format((float) $rfq->budget, 2, '.', ''),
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
     * Export filtered Purchase Orders to CSV.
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

        $filename = 'procureflow-purchase-orders-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($orders) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'PO Number',
                'RFQ Reference',
                'Buyer Organization',
                'Supplier Organization',
                'Supplier M-Pesa Phone',
                'Total Amount (KES)',
                'PO Status',
                'M-Pesa Receipt',
                'Issued Date',
            ]);

            foreach ($orders as $po) {
                $latestReceipt = $po->payments->last()?->transaction_reference ?? 'Unpaid';

                fputcsv($handle, [
                    'PO-' . $po->id,
                    $po->rfq?->title ?? 'N/A',
                    $po->buyer?->company_name ?? 'N/A',
                    $po->supplier?->company_name ?? 'N/A',
                    $po->supplier?->phone_number ?? 'N/A',
                    number_format((float) $po->total_amount, 2, '.', ''),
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
     * Export M-Pesa Payment Audit Log to CSV (Admin / Finance Admin).
     */
    public function exportPayments(Request $request): StreamedResponse
    {
        $payments = Payment::with(['purchaseOrder.supplier', 'purchaseOrder.rfq'])
            ->latest()
            ->get();

        $filename = 'procureflow-mpesa-payments-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($payments) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Payment ID',
                'Transaction Reference',
                'PO Number',
                'RFQ Title',
                'Recipient Supplier',
                'M-Pesa Phone',
                'Amount (KES)',
                'Status',
                'Transaction Timestamp',
            ]);

            foreach ($payments as $payment) {
                fputcsv($handle, [
                    $payment->id,
                    $payment->transaction_reference ?? 'N/A',
                    'PO-' . $payment->purchase_order_id,
                    $payment->purchaseOrder?->rfq?->title ?? 'N/A',
                    $payment->purchaseOrder?->supplier?->company_name ?? 'N/A',
                    $payment->phone_number,
                    number_format((float) $payment->amount, 2, '.', ''),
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
