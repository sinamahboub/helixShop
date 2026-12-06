<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\ZarinPalGateway;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ZarinPalHttpGateway implements ZarinPalGateway
{
    public function requestPayment(int $amountRials, string $description, string $callbackUrl, array $metadata = []): array
    {
        $response = Http::timeout(15)->post($this->baseUrl().'/payment/request.json', [
            'merchant_id' => $this->merchantId(),
            'amount' => $amountRials,
            'currency' => 'IRR',
            'callback_url' => $callbackUrl,
            'description' => $description,
            'metadata' => $metadata,
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('ZarinPal request failed with HTTP '.$response->status());
        }

        $data = $response->json('data');

        if (! is_array($data) || ($data['code'] ?? null) !== 100 || empty($data['authority'])) {
            throw new RuntimeException('ZarinPal request rejected: '.json_encode($data));
        }

        return ['authority' => (string) $data['authority']];
    }

    public function verifyPayment(string $authority, int $amountRials): array
    {
        $response = Http::timeout(15)->post($this->baseUrl().'/payment/verify.json', [
            'merchant_id' => $this->merchantId(),
            'authority' => $authority,
            'amount' => $amountRials,
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('ZarinPal verify failed with HTTP '.$response->status());
        }

        $data = $response->json('data');

        if (! is_array($data) || ! isset($data['code'])) {
            throw new RuntimeException('ZarinPal verify returned an unexpected payload.');
        }

        return [
            'code' => (int) $data['code'],
            'ref_id' => isset($data['ref_id']) ? (string) $data['ref_id'] : null,
            'card_pan' => isset($data['card_pan']) ? (string) $data['card_pan'] : null,
        ];
    }

    public function startPayUrl(string $authority): string
    {
        return rtrim($this->startPayBase(), '/').'/'.$authority;
    }

    private function baseUrl(): string
    {
        return (string) (config('services.zarinpal.sandbox')
            ? config('services.zarinpal.sandbox_base_url')
            : config('services.zarinpal.base_url'));
    }

    private function startPayBase(): string
    {
        return (string) (config('services.zarinpal.sandbox')
            ? config('services.zarinpal.sandbox_start_pay_base')
            : config('services.zarinpal.start_pay_base'));
    }

    private function merchantId(): string
    {
        $merchantId = (string) config('services.zarinpal.merchant_id');

        if ($merchantId === '') {
            throw new RuntimeException('ZarinPal merchant_id is not configured.');
        }

        return $merchantId;
    }
}
