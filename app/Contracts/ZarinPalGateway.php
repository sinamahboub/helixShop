<?php

declare(strict_types=1);

namespace App\Contracts;

interface ZarinPalGateway
{
    /**
     * Request a payment from ZarinPal (API v4).
     *
     * @param  int  $amountRials  Amount in Rials (integer).
     * @return array{authority: string}
     *
     * @throws \RuntimeException When the gateway cannot be reached or rejects the request.
     */
    public function requestPayment(int $amountRials, string $description, string $callbackUrl, array $metadata = []): array;

    /**
     * Verify a payment with ZarinPal (API v4).
     *
     * @param  int  $amountRials  Amount in Rials (integer), must match the stored order amount.
     * @return array{code: int, ref_id: ?string, card_pan: ?string}
     *
     * @throws \RuntimeException When the gateway cannot be reached.
     */
    public function verifyPayment(string $authority, int $amountRials): array;

    public function startPayUrl(string $authority): string;
}
