<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Exception;

class MpesaService
{
    protected string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = config('services.mpesa.env') === 'live'
            ? 'https://api.safaricom.co.ke'
            : 'https://sandbox.safaricom.co.ke';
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
            throw new Exception('Failed to generate M-Pesa access token.');
        }

        return $response->json('access_token');
    }

    public function stkPush(string $phoneNumber, float $amount, string $accountReference, string $description): array
    {
        $token = $this->generateAccessToken();
        $timestamp = now()->format('YmdHis');
        $shortcode = config('services.mpesa.shortcode');
        $passkey = config('services.mpesa.passkey');
        $password = base64_encode($shortcode . $passkey . $timestamp);

        $response = Http::withToken($token)->post("{$this->baseUrl}/mpesa/stkpush/v1/processrequest", [
            'BusinessShortCode' => $shortcode,
            'Password' => $password,
            'Timestamp' => $timestamp,
            'TransactionType' => 'CustomerPayBillOnline',
            'Amount' => (int) round($amount),
            'PartyA' => $phoneNumber,
            'PartyB' => $shortcode,
            'PhoneNumber' => $phoneNumber,
            'CallBackURL' => config('services.mpesa.callback_url'),
            'AccountReference' => $accountReference,
            'TransactionDesc' => $description,
        ]);

        return $response->json();
    }
}
