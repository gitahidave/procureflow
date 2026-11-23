<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\PurchaseOrder;
use App\Models\Rfq;
use Illuminate\Database\Eloquent\Builder;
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
     * Resolve a company/KRA name from an entity (supports ->company->name, ->company_name, and ->name).
     */
    private function resolveCompanyName($entity): string
    {
        if (! $entity) {
            return 'N/A';
        }

        return data_get($entity, 'company.name')
            ?? data_get($entity, 'company_name')
            ?? data_get($entity, 'name')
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
     * Resolve taxable (net) amount as a formatted string.
     */
    private function resolveTaxableAmount(PurchaseOrder $po): string
    {
        if ($po->subtotal_amount !== null) {
            return number_format((float) $po->subtotal_amount, 2, '.', '');
        }

        $vatRate = (float) ($po->vat_rate ?? 16.00);
        $grossTotal = (float) $po->total_amount;

        return $this->calculateVatBreakdown($grossTotal, $vatRate)['net'];
    }

    /**
     * Resolve whether a purchase order is Local or Import.
     */
    private function resolvePurchaseType(PurchaseOrder $po): string
    {
        $rawType = data_get($po, 'purchase_type')
            ?? data_get($po, 'rfq.purchase_type')
            ?? 'Local';

        return strtolower((string) $rawType) === 'import' ? 'Import' : 'Local';
    }

    /**
     * Resolve the eTIMS invoice date for the purchase order.
     */
    private function resolveInvoiceDate(PurchaseOrder $po): string
    {
        $date = $po->etims_transmitted_at
            ?? $po->invoice_date
            ?? $po->created_at;

        return $date ? $date->format('Y-m-d') : 'N/A';
    }

    /**
     * Resolve nature of purchase/sales from RFQ category/title or PO field.
     */
    private function resolveNature(PurchaseOrder $po): string
    {
        return data_get($po, 'nature_of_purchase')
            ?? data_get($po, 'nature_of_sales')
            ?? data_get($po, 'rfq.category')
            ?? data_get($po, 'rfq.title')
            ?? 'N/A';
    }

    /**
     * Resolve custom entry number for import purchases/sales.
     */
    private function resolveCustomEntry(PurchaseOrder $po, string $purchaseType): string
    {
        if ($purchaseType !== 'Import') {
            return 'N/A';
        }

        return data_get($po, 'custom_entry_number')
            ?? data_get($po, 'custom_entry')
            ?? data_get($po, 'rfq.custom_entry_number')
            ?? 'N/A';
    }

    /**
     * Build filtered PurchaseOrder query scoped by user role when applicable.
     */
    private function buildFilteredOrdersQuery(Request $request, bool $isSupplier): Builder
    {
        $user = $request->user();
        $filters = $request->only(['search', 'status']);

        return PurchaseOrder::with(['rfq', 'buyer.company', 'supplier.company'])
            ->when($user, function (Builder $query) use ($user, $isSupplier) {
                if ($isSupplier) {
                    $query->where('supplier_id', $user->id);
                } elseif ($user->role === 'buyer') {
                    $query->where('buyer_id', $user->id);
                }
            })
            ->when($filters['search'] ?? null, function (Builder $query, $search) {
                $cleanId = preg_replace('/^PO-/i', '', trim($search));

                $query->where(function (Builder $q) use ($search, $cleanId) {
                    if ($cleanId !== '' && is_numeric($cleanId)) {
                        $q->where('id', (int) $cleanId);
                    }
                    $q->orWhereHas('rfq', fn (Builder $r) => $r->where('title', 'like', "%{$search}%"))
                        ->orWhereHas('supplier', function (Builder $s) use ($search) {
                            $s->where('company_name', 'like', "%{$search}%")
                                ->orWhereHas('company', function (Builder $c) use ($search) {
                                    $c->where('name', 'like', "%{$search}%")
                                        ->orWhere('kra_pin', 'like', "%{$search}%");
                                });
                        })
                        ->orWhereHas('buyer', function (Builder $b) use ($search) {
                            $b->where('company_name', 'like', "%{$search}%")
                                ->orWhereHas('company', function (Builder $c) use ($search) {
                                    $c->where('name', 'like', "%{$search}%")
                                        ->orWhere('kra_pin', 'like', "%{$search}%");
                                });
                        });
                });
            })
            ->when($filters['status'] ?? null, fn (Builder $q, $status) => $q->where('status', $status))
            ->latest();
    }

    /**
     * Export filtered RFQs to CSV.
     */
    public function exportRfqs(Request $request): StreamedResponse
    {
        $filters = $request->only(['search', 'category', 'status']);

        $rfqs = Rfq::with(['buyer.company', 'items', 'bids'])
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%")
                        ->orWhereHas('buyer', function ($b) use ($search) {
                            $b->where('company_name', 'like', "%{$search}%")
                                ->orWhereHas('company', fn ($c) => $c->where('name', 'like', "%{$search}%"));
                        })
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
                    $this->resolveCompanyName($rfq->buyer),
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
     * Export Purchase CSV for buyers (or Sales CSV automatically when requested by a supplier).
     */
    public function exportPurchaseOrders(Request $request): StreamedResponse
    {
        if ($request->user()?->role === 'supplier') {
            return $this->exportSales($request);
        }

        $orders = $this->buildFilteredOrdersQuery($request, false)->get();
        $filename = 'procureflow-purchases-etims-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($orders) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Purchase Type',
                'Supplier PIN',
                'Supplier Name',
                'Invoice Date',
                'eTims Invoice Number',
                'Nature of Purchase',
                'Custom Entry',
                'Taxable Amount (KES)',
            ]);

            foreach ($orders as $po) {
                $purchaseType = $this->resolvePurchaseType($po);

                fputcsv($handle, [
                    $purchaseType,
                    $this->resolveKraPin($po->supplier),
                    $this->resolveCompanyName($po->supplier),
                    $this->resolveInvoiceDate($po),
                    $po->etims_cu_invoice_no ?? 'N/A',
                    $this->resolveNature($po),
                    $this->resolveCustomEntry($po, $purchaseType),
                    $this->resolveTaxableAmount($po),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Export Sales CSV for suppliers.
     */
    public function exportSales(Request $request): StreamedResponse
    {
        $orders = $this->buildFilteredOrdersQuery($request, true)->get();
        $filename = 'procureflow-sales-etims-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($orders) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Buyer PIN',
                'Buyer Name',
                'Invoice Date',
                'eTims Invoice Number',
                'Nature of Sales',
                'Custom Entry',
                'Taxable Amount (KES)',
            ]);

            foreach ($orders as $po) {
                $purchaseType = $this->resolvePurchaseType($po);

                fputcsv($handle, [
                    $this->resolveKraPin($po->buyer),
                    $this->resolveCompanyName($po->buyer),
                    $this->resolveInvoiceDate($po),
                    $po->etims_cu_invoice_no ?? 'N/A',
                    $this->resolveNature($po),
                    $this->resolveCustomEntry($po, $purchaseType),
                    $this->resolveTaxableAmount($po),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Export M-Pesa Payment Audit Log to CSV.
     */
    public function exportPayments(Request $request): StreamedResponse
    {
        $payments = Payment::with(['purchaseOrder.buyer.company', 'purchaseOrder.supplier.company', 'purchaseOrder.rfq'])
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
                    $this->resolveCompanyName($po?->buyer),
                    $this->resolveKraPin($po?->buyer),
                    $this->resolveCompanyName($po?->supplier),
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
