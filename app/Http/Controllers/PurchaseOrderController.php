<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\PurchaseOrder;
use App\Services\MpesaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    public function __construct(protected MpesaService $mpesaService) {}

    // Normalize Kenyan phone numbers to 254XXXXXXXXX format for Daraja STK Push
    protected function normalizeKenyanPhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);

        if (str_starts_with($digits, '0') && strlen($digits) === 10) {
            return '254' . substr($digits, 1);
        }

        if ((str_starts_with($digits, '7') || str_starts_with($digits, '1')) && strlen($digits) === 9) {
            return '254' . $digits;
        }

        return $digits;
    }

    // Initiate M-Pesa STK Push from the payer/finance handset for a Purchase Order
    public function initiate(Request $request, PurchaseOrder $purchaseOrder)
    {
        $validated = $request->validate([
            'phone_number' => ['required', 'string', 'min:9', 'max:15'],
        ]);

        $payerPhone = $this->normalizeKenyanPhone($validated['phone_number']);
        $amount = $purchaseOrder->total_amount;

        $response = $this->mpesaService->stkPush(
            $payerPhone,
            $amount,
            "PO-{$purchaseOrder->id}",
            "Payment for Purchase Order #{$purchaseOrder->id}"
        );

        if (isset($response['ResponseCode']) && $response['ResponseCode'] === '0') {
            Payment::create([
                'purchase_order_id' => $purchaseOrder->id,
                'transaction_reference' => $response['CheckoutRequestID'], // Temporary until callback updates with M-Pesa receipt
                'amount' => $amount,
                'phone_number' => $payerPhone,
                'status' => 'pending',
            ]);

            return back()->with('success', "M-Pesa STK Push sent to {$payerPhone}. Awaiting PIN confirmation.");
        }

        return back()->withErrors(['error' => $response['errorMessage'] ?? 'M-Pesa STK Push failed.']);
    }

    // Public Webhook Endpoint for Safaricom Callback
    public function callback(Request $request)
    {
        $data = $request->input('Body.stkCallback');
        Log::info('M-Pesa Callback Received:', $data ?? []);

        if (!$data) {
            return response()->json(['ResultCode' => 1, 'ResultDesc' => 'Invalid payload']);
        }

        $checkoutRequestId = $data['CheckoutRequestID'];
        $resultCode = $data['ResultCode'];

        $payment = Payment::where('transaction_reference', $checkoutRequestId)->first();

        if ($payment) {
            if ($resultCode === 0) {
                $metadata = collect($data['CallbackMetadata']['Item']);
                $receipt = $metadata->firstWhere('Name', 'MpesaReceiptNumber')['Value'] ?? $checkoutRequestId;

                $payment->update([
                    'transaction_reference' => $receipt,
                    'status' => 'completed',
                ]);

                $payment->purchaseOrder()->update(['status' => 'fulfilled']);
            } else {
                $payment->update(['status' => 'failed']);
            }
        }

        return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
    }
}
