<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\PurchaseOrder;
use App\Services\MpesaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class PaymentController extends Controller
{
    public function __construct(protected MpesaService $mpesaService) {}

    // Normalize Kenyan phone numbers to 254XXXXXXXXX format for Daraja APIs
    protected function normalizeKenyanPhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (str_starts_with($digits, '0') && strlen($digits) === 10) {
            return '254' . substr($digits, 1);
        }

        if ((str_starts_with($digits, '7') || str_starts_with($digits, '1')) && strlen($digits) === 9) {
            return '254' . $digits;
        }

        return $digits;
    }

    // Resolve supplier phone number cleanly across common PurchaseOrder relationship shapes
    protected function resolveSupplierPhone(PurchaseOrder $purchaseOrder): ?string
    {
        $purchaseOrder->loadMissing(['supplier', 'rfq.supplier', 'bid.supplier']);

        $phone = $purchaseOrder->supplier?->phone_number
            ?? $purchaseOrder->rfq?->supplier?->phone_number
            ?? $purchaseOrder->bid?->supplier?->phone_number
            ?? null;

        return $phone ? $this->normalizeKenyanPhone($phone) : null;
    }

    // Initiate M-Pesa STK Push from the payer/finance handset for a Purchase Order
    public function initiate(Request $request, PurchaseOrder $purchaseOrder)
    {
        $validated = $request->validate([
            'phone_number' => ['required', 'string', 'min:9', 'max:15'],
        ]);

        $payerPhone = $this->normalizeKenyanPhone($validated['phone_number']);
        $amount = (float) $purchaseOrder->total_amount;

        $response = $this->mpesaService->stkPush(
            $payerPhone,
            $amount,
            "PO-{$purchaseOrder->id}",
            "PO #{$purchaseOrder->id}"
        );

        if (isset($response['ResponseCode']) && (string) $response['ResponseCode'] === '0') {
            Payment::create([
                'purchase_order_id' => $purchaseOrder->id,
                'transaction_reference' => $response['CheckoutRequestID'], // Temporary until STK callback updates with M-Pesa receipt
                'amount' => $amount,
                'phone_number' => $payerPhone,
                'status' => 'pending',
            ]);

            return back()->with('success', "M-Pesa STK Push sent to {$payerPhone}. Awaiting PIN confirmation.");
        }

        return back()->withErrors([
            'error' => $response['errorMessage'] ?? $response['ResponseDescription'] ?? 'M-Pesa STK Push failed.',
        ]);
    }

    // Public Webhook Endpoint for Safaricom STK Callback -> Triggers B2C Supplier Payout
    public function callback(Request $request): JsonResponse
    {
        $data = $request->input('Body.stkCallback');
        Log::info('M-Pesa STK Callback Received:', $data ?? []);

        if (! $data) {
            return response()->json(['ResultCode' => 1, 'ResultDesc' => 'Invalid payload']);
        }

        $checkoutRequestId = $data['CheckoutRequestID'] ?? null;
        $resultCode = (int) ($data['ResultCode'] ?? -1);

        if (! $checkoutRequestId) {
            return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
        }

        $payment = Payment::where('transaction_reference', $checkoutRequestId)->first();

        if (! $payment) {
            return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
        }

        // Guard against duplicate STK callback retries
        if (in_array($payment->status, ['disbursing', 'completed'], true)) {
            return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
        }

        if ($resultCode !== 0) {
            $payment->update(['status' => 'failed']);

            return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
        }

        $metadata = collect($data['CallbackMetadata']['Item'] ?? []);
        $receipt = optional($metadata->firstWhere('Name', 'MpesaReceiptNumber'))['Value'] ?? $checkoutRequestId;

        $purchaseOrder = $payment->purchaseOrder;
        $supplierPhone = $purchaseOrder ? $this->resolveSupplierPhone($purchaseOrder) : null;

        if (! $purchaseOrder || ! $supplierPhone) {
            $payment->update([
                'transaction_reference' => $receipt,
                'status' => 'completed',
            ]);

            $purchaseOrder?->update(['status' => 'fulfilled']);

            Log::warning('STK succeeded, but supplier phone number was not found for B2C payout', [
                'payment_id' => $payment->id,
                'purchase_order_id' => $purchaseOrder?->id,
            ]);

            return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
        }

        try {
            $b2cResponse = $this->mpesaService->b2cPayment(
                supplierPhone: $supplierPhone,
                amount: (float) $payment->amount,
                remarks: "Supplier payout for PO #{$purchaseOrder->id}",
                occasion: "PO-{$purchaseOrder->id}"
            );

            $conversationId = $b2cResponse['ConversationID'] ?? null;

            $payment->update([
                // Store B2C ConversationID temporarily so b2cResult can match this payment;
                // store buyer receipt in notes if you have one, or keep ConversationID until B2C finishes.
                'transaction_reference' => $conversationId ?: $receipt,
                'status' => 'disbursing',
            ]);

            Log::info('B2C payout initiated for supplier', [
                'payment_id' => $payment->id,
                'purchase_order_id' => $purchaseOrder->id,
                'buyer_receipt' => $receipt,
                'supplier_phone' => $supplierPhone,
                'b2c_response' => $b2cResponse,
            ]);
        } catch (Throwable $e) {
            Log::error('Failed to initiate B2C payout after STK callback', [
                'payment_id' => $payment->id,
                'purchase_order_id' => $purchaseOrder->id,
                'error' => $e->getMessage(),
            ]);

            $payment->update([
                'transaction_reference' => $receipt,
                'status' => 'disbursement_failed',
            ]);
        }

        return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
    }

    // Public Webhook Endpoint for Safaricom B2C ResultURL
    public function b2cResult(Request $request): JsonResponse
    {
        $result = $request->input('Result', []);
        Log::info('M-Pesa B2C Result Received:', $result);

        $conversationId = $result['ConversationID'] ?? null;
        $resultCode = (int) ($result['ResultCode'] ?? -1);

        if (! $conversationId) {
            return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
        }

        $payment = Payment::where('transaction_reference', $conversationId)->first();

        if (! $payment) {
            return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
        }

        if ($resultCode === 0) {
            $supplierReceipt = $result['TransactionID'] ?? $conversationId;

            $payment->update([
                'transaction_reference' => $supplierReceipt,
                'status' => 'completed',
            ]);

            $payment->purchaseOrder()?->update(['status' => 'fulfilled']);
        } else {
            $payment->update([
                'status' => 'disbursement_failed',
            ]);
        }

        return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
    }

    // Public Webhook Endpoint for Safaricom B2C QueueTimeOutURL
    public function b2cTimeout(Request $request): JsonResponse
    {
        Log::warning('M-Pesa B2C Timeout Received:', $request->all());

        return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
    }
}
