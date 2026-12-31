<?php

namespace App\Tracking;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Optional GA4 Measurement Protocol server event (purchase).
 * Disabled unless GA4_MEASUREMENT_PROTOCOL=true with real credentials.
 */
class Ga4Client
{
    public function enabled(): bool
    {
        return (bool) config('tracking.ga4.measurement_protocol')
            && config('tracking.ga4.measurement_id') !== 'G-YOUR_MEASUREMENT_ID'
            && config('tracking.ga4.api_secret') !== 'YOUR_GA4_API_SECRET';
    }

    public function purchase(array $order, string $clientId): array
    {
        $payload = [
            'client_id' => $clientId,
            'events' => [[
                'name' => 'purchase',
                'params' => [
                    'transaction_id' => (string) $order['order_id'],
                    'currency' => $order['currency'],
                    'value' => $order['value'],
                    'items' => $order['items'],
                ],
            ]],
        ];

        if (! $this->enabled()) {
            return ['status' => 'simulated', 'response' => $payload];
        }

        try {
            // Measurement Protocol takes credentials as query parameters.
            $response = Http::timeout(5)->post(
                'https://www.google-analytics.com/mp/collect?measurement_id='
                .urlencode((string) config('tracking.ga4.measurement_id'))
                .'&api_secret='.urlencode((string) config('tracking.ga4.api_secret')),
                $payload
            );

            return ['status' => $response->successful() ? 'sent' : 'failed', 'response' => $response->body()];
        } catch (Throwable $e) {
            Log::warning('GA4 MP send exception', ['message' => $e->getMessage()]);

            return ['status' => 'failed', 'response' => $e->getMessage()];
        }
    }
}
