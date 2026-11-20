<?php

namespace App\Services;

use App\Models\PurchaseOrder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class EtimsInvoiceService
{
    public function generateAndTransmit(PurchaseOrder $order): PurchaseOrder
    {
        $order->loadMissing(['rfq.items', 'buyer', 'supplier', 'payments']);

        $vatRate = (float) ($order->vat_rate ?? 16.00);
        $grossTotal = (float) $order->total_amount;

        // Calculate net taxable amount & VAT from gross total (16% standard VAT)
        $divisor = 1 + ($vatRate / 100);
        $subtotal = round($grossTotal / $divisor, 2);
        $vatAmount = round($grossTotal - $subtotal, 2);

        $invoiceNumber = $order->invoice_number ?: ('INV-PO-' . str_pad((string) $order->id, 5, '0', STR_PAD_LEFT));

        $sellerPin = data_get($order->supplier, 'company.kra_pin')
            ?? data_get($order->supplier, 'kra_pin')
            ?? 'UNKNOWN';

        $buyerPin = data_get($order->buyer, 'company.kra_pin')
            ?? data_get($order->buyer, 'kra_pin')
            ?? 'UNKNOWN';

        $latestPayment = $order->payments->last();

        $payload = [
            'invoice_number' => $invoiceNumber,
            'po_number' => 'PO-' . $order->id,
            'branch_id' => config('services.etims.branch_id', '00'),
            'seller_tin' => $sellerPin,
            'seller_name' => $order->supplier?->company_name ?? $order->supplier?->name,
            'buyer_tin' => $buyerPin,
            'buyer_name' => $order->buyer?->company_name ?? $order->buyer?->name,
            'payment_reference' => $latestPayment?->transaction_reference,
            'currency' => 'KES',
            'subtotal_amount' => $subtotal,
            'vat_rate' => $vatRate,
            'vat_amount' => $vatAmount,
            'total_amount' => $grossTotal,
            'items' => $order->rfq?->items?->map(function ($item) {
                return [
                    'name' => $item->item_name,
                    'quantity' => (int) $item->quantity,
                    'unit_price' => (float) $item->unit_price,
                ];
            })->values()->all() ?? [],
        ];

        $baseUrl = config('services.etims.base_url');
        $apiKey = config('services.etims.api_key');

        // Live / Gateway eTIMS transmission when endpoint is configured
        if (! empty($baseUrl)) {
            try {
                $response = Http::timeout(15)
                    ->acceptJson()
                    ->when(! empty($apiKey), fn ($req) => $req->withToken($apiKey))
                    ->post(rtrim($baseUrl, '/') . '/invoices/register', $payload);

                if ($response->successful()) {
                    $data = $response->json();

                    $order->update([
                        'invoice_number' => $invoiceNumber,
                        'subtotal_amount' => $subtotal,
                        'vat_rate' => $vatRate,
                        'vat_amount' => $vatAmount,
                        'etims_status' => 'transmitted',
                        'etims_cu_id' => data_get($data, 'cu_id') ?? data_get($data, 'sdcId'),
                        'etims_cu_invoice_no' => data_get($data, 'cu_invoice_no') ?? data_get($data, 'rcptNo'),
                        'etims_receipt_signature' => data_get($data, 'receipt_signature') ?? data_get($data, 'intrlData'),
                        'etims_qr_url' => data_get($data, 'qr_url') ?? data_get($data, 'qrCodeUrl'),
                        'etims_transmitted_at' => now(),
                        'etims_response_message' => data_get($data, 'message', 'Registered with eTIMS'),
                    ]);

                    return $order->fresh();
                }

                Log::warning('eTIMS gateway returned non-success status', [
                    'po_id' => $order->id,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                $order->update([
                    'invoice_number' => $invoiceNumber,
                    'subtotal_amount' => $subtotal,
                    'vat_rate' => $vatRate,
                    'vat_amount' => $vatAmount,
                    'etims_status' => 'failed',
                    'etims_response_message' => 'Gateway error (' . $response->status() . '): ' . Str::limit($response->body(), 200),
                ]);

                return $order->fresh();
            } catch (\Throwable $e) {
                Log::error('eTIMS transmission exception', [
                    'po_id' => $order->id,
                    'error' => $e->getMessage(),
                ]);

                if (! config('services.etims.allow_simulation', true)) {
                    $order->update([
                        'invoice_number' => $invoiceNumber,
                        'subtotal_amount' => $subtotal,
                        'vat_rate' => $vatRate,
                        'vat_amount' => $vatAmount,
                        'etims_status' => 'failed',
                        'etims_response_message' => $e->getMessage(),
                    ]);

                    return $order->fresh();
                }
            }
        }

        // Local / Demo fallback when no live eTIMS gateway URL is configured
        $simReceiptNo = 'SIM-' . now()->format('Ymd') . '-' . str_pad((string) $order->id, 4, '0', STR_PAD_LEFT);
        $simSignature = strtoupper(hash('sha256', $invoiceNumber . '|' . $sellerPin . '|' . $buyerPin . '|' . $grossTotal));

        $order->update([
            'invoice_number' => $invoiceNumber,
            'subtotal_amount' => $subtotal,
            'vat_rate' => $vatRate,
            'vat_amount' => $vatAmount,
            'etims_status' => 'simulated',
            'etims_cu_id' => 'ETIMS-SIM-OSCU',
            'etims_cu_invoice_no' => $simReceiptNo,
            'etims_receipt_signature' => substr($simSignature, 0, 32),
            'etims_qr_url' => null,
            'etims_transmitted_at' => now(),
            'etims_response_message' => 'Generated in local simulation mode (configure ETIMS_BASE_URL for live OSCU/VSCU transmission).',
        ]);

        return $order->fresh();
    }
}
