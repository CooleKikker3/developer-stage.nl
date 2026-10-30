<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Betalingen via Mollie (iDEAL, kaart, enz.). Alleen de twee aanroepen die de Stagepas nodig heeft.
 * Sleutel in MOLLIE_KEY: test_... voor proefbetalingen, live_... voor echt geld.
 */
class Mollie
{
    private const URL = 'https://api.mollie.com/v2';

    public function isConfigured(): bool
    {
        return filled(config('services.mollie.key'));
    }

    /**
     * Nieuwe betaling. De student gaat naar checkout_url en komt daarna terug op $redirectUrl.
     *
     * @return array{id: string, status: string, checkout_url: string}
     */
    public function createPayment(string $amount, string $description, string $redirectUrl, array $metadata): array
    {
        $payload = [
            'amount' => ['currency' => 'EUR', 'value' => $amount],
            'description' => $description,
            'redirectUrl' => $redirectUrl,
            'metadata' => $metadata,
        ];

        // Mollie kan localhost niet bereiken; lokaal halen we de status op bij terugkomst (zie PassController::sync)
        $webhook = route('mollie.webhook');
        if (! str_contains($webhook, 'localhost') && ! str_contains($webhook, '127.0.0.1')) {
            $payload['webhookUrl'] = $webhook;
        }

        $response = $this->client()->post('/payments', $payload);
        if ($response->failed()) {
            throw new RuntimeException('Mollie: '.($response->json('detail') ?? $response->status()));
        }

        return [
            'id' => $response->json('id'),
            'status' => $response->json('status'),
            'checkout_url' => $response->json('_links.checkout.href'),
        ];
    }

    /** Status van een betaling: open, pending, authorized, paid, failed, canceled of expired */
    public function status(string $paymentId): ?string
    {
        $response = $this->client()->get('/payments/'.rawurlencode($paymentId));

        return $response->successful() ? $response->json('status') : null;
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl(self::URL)->withToken(config('services.mollie.key'))->timeout(15)->acceptJson();
    }
}
