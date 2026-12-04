<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MpesaService
{
    protected string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = config('services.mpesa.env') === 'live'
            ? 'https://api.safaricom.co.ke'
            : 'https://sandbox.safaricom.co.ke';
    }

    public function formatPhoneNumber(string $phoneNumber): string
    {
        $digits = preg_replace('/\D+/', '', $phoneNumber) ?? '';

        if (str_starts_with($digits, '0')) {
            return '254' . substr($digits, 1);
        }

        if (str_starts_with($digits, '7') || str_starts_with($digits, '1')) {
            return '254' . $digits;
        }

        return $digits;
    }

    public function generateAccessToken(): string
    {
        $credentials = base64_encode(
            config('services.mpesa.consumer_key') . ':' . config('services.mpesa.consumer_secret')
        );

        $response = Http::withHeaders([
            'Authorization' => 'Basic ' . $credentials,
        ])->get("{$this->baseUrl}/oauth/v1/generate?grant_type=client_credentials");

        if ($response->failed()) {
            throw new Exception('Failed to generate M-Pesa access token: ' . $response->body());
        }

        return (string) $response->json('access_token');
    }

    public function stkPush(string $phoneNumber, float $amount, string $accountReference, string $description): array
    {
        $token = $this->generateAccessToken();
        $timestamp = now()->format('YmdHis');
        $shortcode = (string) config('services.mpesa.shortcode');
        $passkey = (string) config('services.mpesa.passkey');
        $password = base64_encode($shortcode . $passkey . $timestamp);
        $formattedPhone = $this->formatPhoneNumber($phoneNumber);

        $response = Http::withToken($token)->post("{$this->baseUrl}/mpesa/stkpush/v1/processrequest", [
            'BusinessShortCode' => $shortcode,
            'Password' => $password,
            'Timestamp' => $timestamp,
            'TransactionType' => 'CustomerPayBillOnline',
            'Amount' => (int) round($amount),
            'PartyA' => $formattedPhone,
            'PartyB' => $shortcode,
            'PhoneNumber' => $formattedPhone,
            'CallBackURL' => config('services.mpesa.callback_url'),
            'AccountReference' => substr($accountReference, 0, 12),
            'TransactionDesc' => substr($description, 0, 13),
        ]);

        if ($response->failed()) {
            Log::error('M-Pesa STK Push HTTP error', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
        }

        return $response->json() ?? [];
    }

    /**
     * Disburse funds from your B2C shortcode to a supplier's M-Pesa phone number.
     */
    public function b2cPayment(
        string $supplierPhone,
        float $amount,
        string $remarks = 'Supplier PO Settlement',
        string $occasion = 'PurchaseOrder',
        string $commandId = 'BusinessPayment'
    ): array {
        $token = $this->generateAccessToken();
        $formattedPhone = $this->formatPhoneNumber($supplierPhone);
        $shortcode = (string) config('services.mpesa.b2c_shortcode');
        $initiatorName = (string) config('services.mpesa.initiator_name');
        $securityCredential = (string) config('services.mpesa.security_credential');
        $resultUrl = (string) config('services.mpesa.b2c_result_url');
        $timeoutUrl = (string) config('services.mpesa.b2c_timeout_url');

        if (
            $shortcode === '' ||
            $initiatorName === '' ||
            $securityCredential === '' ||
            $resultUrl === '' ||
            $timeoutUrl === ''
        ) {
            throw new Exception('Missing M-Pesa B2C configuration values in config/services.php.');
        }

        $response = Http::withToken($token)->post("{$this->baseUrl}/mpesa/b2c/v1/paymentrequest", [
            'InitiatorName' => $initiatorName,
            'SecurityCredential' => $securityCredential,
            'CommandID' => $commandId,
            'Amount' => (int) round($amount),
            'PartyA' => $shortcode,
            'PartyB' => $formattedPhone,
            'Remarks' => substr($remarks, 0, 100),
            'QueueTimeOutURL' => $timeoutUrl,
            'ResultURL' => $resultUrl,
            'Occasion' => substr($occasion, 0, 100),
        ]);

        if ($response->failed()) {
            Log::error('M-Pesa B2C payment HTTP error', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
        }

        return $response->json() ?? [];
    }
}
