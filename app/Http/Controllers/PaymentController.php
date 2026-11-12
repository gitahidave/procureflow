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

    // Initiate M-Pesa STK Push for a Purchase Order (Finance Admin only)
    public function initiate(Request $request, PurchaseOrder $purchaseOrder)
    {
        $supplierPhone = $purchaseOrder->supplier->phone_number;
        $amount = $purchaseOrder->total_amount;

        $response = $this->mpesaService->stkPush(
            $supplierPhone,
            $amount,
            "PO-{$purchaseOrder->id}",
            "Payment for Purchase Order #{$purchaseOrder->id}"
        );

        if (isset($response['ResponseCode']) && $response['ResponseCode'] === '0') {
            Payment::create([
                'purchase_order_id' => $purchaseOrder->id,
                'transaction_reference' => $response['CheckoutRequestID'], // Temporary until callback updates with M-Pesa receipt
                'amount' => $amount,
                'phone_number' => $supplierPhone,
                'status' => 'pending',
            ]);

            return back()->with('success', 'M-Pesa STK Push sent. Awaiting confirmation.');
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
