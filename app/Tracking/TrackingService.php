<?php

namespace App\Tracking;

use App\Jobs\SendCapiEvent;
use App\Models\TrackingEventLog;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Throwable;

/**
 * Builds one event and sends it from both sides with the SAME event_id:
 *
 *   browser  fbq('track', 'Purchase', {...}, {eventID: '...'})
 *   server   POST /{pixel_id}/events  {event_name: 'Purchase', event_id: '...'}
 *
 * Meta deduplicates the pair by (event_name, event_id), so the conversion
 * is counted once even though it is reported twice for reliability.
 */
class TrackingService
{
    public function __construct(private MetaCapiClient $capi) {}

    /**
     * @param  array  $customData  currency, value, content_ids, contents, num_items, order_id
     * @param  array  $customer    raw email/phone (hashed here, never sent raw)
     * @return array{event_id: string, browser: array, server: array, datalayer: ?array, status: string}
     */
    public function track(string $eventName, array $customData = [], array $customer = [], ?Request $request = null, ?array $ga4Items = null): array
    {
        $eventId = (string) Str::uuid();
        $request ??= request();

        $browserPayload = [
            'event_name' => $eventName,
            'event_id' => $eventId,
            'custom_data' => $customData,
        ];

        $serverEvent = $this->serverEvent($eventName, $eventId, $customData, $customer, $request);

        $status = 'simulated';
        try {
            if (config('tracking.meta.queue')) {
                SendCapiEvent::dispatch($serverEvent);
                $status = 'queued';
            } else {
                $status = $this->capi->send($serverEvent)['status'];
            }
        } catch (Throwable) {
            // Tracking failure must never break the page or checkout.
            $status = 'failed';
        }

        $this->log($eventName, $eventId, 'browser', $browserPayload, 'fired');
        $this->log($eventName, $eventId, 'server', $serverEvent, $status);

        return [
            'event_id' => $eventId,
            'browser' => $browserPayload,
            'server' => $serverEvent,
            'datalayer' => $ga4Items !== null ? $this->dataLayer($eventName, $customData, $ga4Items) : null,
            'status' => $status,
        ];
    }

    public function serverEvent(string $eventName, string $eventId, array $customData, array $customer, Request $request): array
    {
        $userData = array_filter([
            'em' => UserDataHasher::email($customer['email'] ?? null),
            'ph' => UserDataHasher::phone($customer['phone'] ?? null),
            'client_ip_address' => $request->ip(),
            'client_user_agent' => $request->userAgent(),
            'fbp' => $request->cookie('_fbp'),
            'fbc' => $request->cookie('_fbc'),
        ], fn ($value) => $value !== null && $value !== '');

        return array_filter([
            'event_name' => $eventName,
            'event_time' => time(),
            'event_id' => $eventId,
            'action_source' => 'website',
            'event_source_url' => $request->fullUrl(),
            'user_data' => $userData,
            'custom_data' => $customData,
        ], fn ($value) => $value !== null && $value !== [] && $value !== '');
    }

    /** GA4 ecommerce dataLayer push for GTM, mirroring the Meta funnel. */
    public function dataLayer(string $metaEvent, array $customData, array $items): ?array
    {
        $ga4Event = [
            'ViewContent' => 'view_item',
            'AddToCart' => 'add_to_cart',
            'InitiateCheckout' => 'begin_checkout',
            'Purchase' => 'purchase',
        ][$metaEvent] ?? null;

        if ($ga4Event === null) {
            return null;
        }

        $ecommerce = [
            'currency' => $customData['currency'] ?? config('tracking.meta.currency'),
            'value' => $customData['value'] ?? 0,
            'items' => $items,
        ];

        if ($ga4Event === 'purchase' && isset($customData['order_id'])) {
            $ecommerce['transaction_id'] = (string) $customData['order_id'];
        }

        return ['event' => $ga4Event, 'ecommerce' => $ecommerce];
    }

    private function log(string $eventName, string $eventId, string $source, array $payload, string $status): void
    {
        try {
            TrackingEventLog::create([
                'event_name' => $eventName,
                'event_id' => $eventId,
                'source' => $source,
                'status' => $status,
                'payload' => $payload,
            ]);
        } catch (Throwable) {
            // Logging is best-effort in the demo.
        }
    }
}
