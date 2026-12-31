<?php

namespace App\Tracking;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Sends server events to the Meta Conversions API (Graph API).
 *
 * With placeholder credentials the client runs in simulated mode: the exact
 * payload is built and logged, but no request is made. Tracking must never
 * break a page or a checkout, so every failure is caught and logged.
 */
class MetaCapiClient
{
    public function configured(): bool
    {
        $pixelId = (string) config('tracking.meta.pixel_id');
        $token = (string) config('tracking.meta.capi_access_token');

        return $pixelId !== '' && $pixelId !== 'YOUR_PIXEL_ID'
            && $token !== '' && $token !== 'YOUR_CAPI_ACCESS_TOKEN';
    }

    /**
     * @return array{status: string, response: mixed}
     */
    public function send(array $event): array
    {
        $payload = ['data' => [$event]];

        if ($testCode = config('tracking.meta.test_event_code')) {
            $payload['test_event_code'] = $testCode;
        }

        if (! $this->configured()) {
            Log::info('CAPI simulated send (placeholder credentials)', [
                'event_name' => $event['event_name'] ?? null,
                'event_id' => $event['event_id'] ?? null,
            ]);

            return ['status' => 'simulated', 'response' => $payload];
        }

        try {
            $version = config('tracking.meta.graph_api_version', 'v21.0');
            $pixelId = config('tracking.meta.pixel_id');

            $response = Http::timeout(5)
                ->acceptJson()
                ->post("https://graph.facebook.com/{$version}/{$pixelId}/events", array_merge($payload, [
                    'access_token' => config('tracking.meta.capi_access_token'),
                ]));

            if ($response->failed()) {
                Log::warning('CAPI send failed', [
                    'event_name' => $event['event_name'] ?? null,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return ['status' => 'failed', 'response' => $response->json()];
            }

            return ['status' => 'sent', 'response' => $response->json()];
        } catch (Throwable $e) {
            Log::warning('CAPI send exception', ['message' => $e->getMessage()]);

            return ['status' => 'failed', 'response' => $e->getMessage()];
        }
    }
}
