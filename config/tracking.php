<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Meta Pixel + Conversions API
    |--------------------------------------------------------------------------
    | Placeholders only in this demo. Put your own Pixel ID and CAPI access
    | token in .env (never commit them). While placeholders are in place the
    | demo runs in simulated mode: events are built and logged exactly as
    | they would be sent, but no request leaves the server.
    */
    'meta' => [
        'pixel_id' => env('META_PIXEL_ID', 'YOUR_PIXEL_ID'),
        'capi_access_token' => env('META_CAPI_ACCESS_TOKEN', 'YOUR_CAPI_ACCESS_TOKEN'),
        'graph_api_version' => env('META_GRAPH_API_VERSION', 'v21.0'),
        // Set from Events Manager > Test Events to verify without polluting live data.
        'test_event_code' => env('META_TEST_EVENT_CODE'),
        'currency' => env('TRACKING_CURRENCY', 'BDT'),
        // Dispatch CAPI sends through the queue instead of inline.
        'queue' => env('META_CAPI_QUEUE', false),
    ],

    'gtm' => [
        'container_id' => env('GTM_CONTAINER_ID', 'YOUR_GTM_CONTAINER_ID'),
    ],

    'ga4' => [
        'measurement_id' => env('GA4_MEASUREMENT_ID', 'G-YOUR_MEASUREMENT_ID'),
        'api_secret' => env('GA4_API_SECRET', 'YOUR_GA4_API_SECRET'),
        // Optional server-side purchase via Measurement Protocol.
        'measurement_protocol' => env('GA4_MEASUREMENT_PROTOCOL', false),
    ],
];
