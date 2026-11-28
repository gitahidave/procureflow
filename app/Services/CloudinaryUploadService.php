<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class CloudinaryUploadService
{
    public function upload(UploadedFile $file, ?string $folder = null): string
    {
        $cloudName = config('services.cloudinary.cloud_name');
        $apiKey = config('services.cloudinary.api_key');
        $apiSecret = config('services.cloudinary.api_secret');

        // Fallback to local public disk if Cloudinary isn't configured (e.g., offline local dev)
        if (! $cloudName || ! $apiKey || ! $apiSecret) {
            $path = $file->store($folder ?? 'delivery-proofs', 'public');
            return "/storage/{$path}";
        }

        $targetFolder = $folder ?? config('services.cloudinary.folder', 'procureflow/delivery-proofs');
        $timestamp = time();

        // Cloudinary requires parameters sorted alphabetically (excluding api_key, file, signature)
        $paramsToSign = [
            'folder' => $targetFolder,
            'timestamp' => $timestamp,
        ];
        ksort($paramsToSign);

        $signatureString = collect($paramsToSign)
            ->map(fn ($value, $key) => "{$key}={$value}")
            ->implode('&') . $apiSecret;

        $signature = sha1($signatureString);

        $response = Http::attach(
            'file',
            fopen($file->getRealPath(), 'r'),
            $file->getClientOriginalName()
        )->post("https://api.cloudinary.com/v1_1/{$cloudName}/auto/upload", [
            'api_key' => $apiKey,
            'timestamp' => $timestamp,
            'folder' => $targetFolder,
            'signature' => $signature,
        ]);

        if ($response->failed() || ! $response->json('secure_url')) {
            throw new RuntimeException('Cloudinary upload failed: ' . $response->body());
        }

        return $response->json('secure_url');
    }
}
