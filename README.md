# Laravel Meta Pixel + Conversions API Tracking

Browser Meta Pixel **and** server Conversions API (CAPI) tracking for a Laravel
store, with **event deduplication**, GTM dataLayer and GA4 ecommerce events —
built and maintained by [Abu Sayd (Laravel Doctor)](https://webdevloper.koyrabazar.com).

This is a working demo store that proves the exact setup I deliver for clients:
every funnel event is reported twice (browser + server) with the **same
`event_id`**, so Meta counts each conversion once — while the server copy
survives ad blockers, iOS restrictions and closed tabs.

## What it proves

- **Deduplication done right** — one UUID generated per event, shared by
  `fbq('track', ..., {eventID})` and the CAPI `event_id`
- **Advanced matching** — email/phone normalised and SHA-256 hashed
  (Bangladeshi `01…` numbers converted to `8801…`), raw PII never sent
- **Full funnel** — PageView, ViewContent, AddToCart, InitiateCheckout,
  Purchase with BDT value, `content_ids`, `num_items`, `order_id`
- **Match quality signals** — `_fbp`/`_fbc` cookies, client IP and user agent
  forwarded on every server event
- **GTM + GA4** — dataLayer pushes (`view_item`, `add_to_cart`,
  `begin_checkout`, `purchase`) in GA4 ecommerce structure, plus an optional
  GA4 Measurement Protocol server purchase
- **Test Events ready** — `META_TEST_EVENT_CODE` verifies in Events Manager
  without polluting live data
- **Checkout-safe** — tracking failures are caught and logged; an order never
  fails because Meta's API is down. Queue-ready sender included
- **Event log dashboard** — `/tracking-log` shows every browser/server pair,
  the shared dedup key and both payloads

## Screenshots

**Event log — browser + server deduplicated pairs** (the proof screenshot):

![Event log dashboard showing deduplicated browser and server event pairs](docs/screenshots/event-log.png)

| Storefront | Product (ViewContent) | Checkout (InitiateCheckout) |
|---|---|---|
| ![Demo storefront](docs/screenshots/storefront.png) | ![Product page](docs/screenshots/product.png) | ![COD checkout](docs/screenshots/checkout.png) |


## How deduplication works

```
Browser   fbq('track', 'Purchase', {value: 850, currency: 'BDT'},
              {eventID: '9b1d…-uuid'})
Server    POST https://graph.facebook.com/v21.0/{pixel_id}/events
          { "event_name": "Purchase", "event_id": "9b1d…-uuid", … }

Meta      same (event_name, event_id)  →  counted ONCE
```

| Event | Browser Pixel | Server CAPI | GTM / GA4 | Dedup key |
|---|---|---|---|---|
| PageView | ✅ | ✅ | — | `event_id` |
| ViewContent | ✅ | ✅ | `view_item` | `event_id` |
| AddToCart | ✅ | ✅ | `add_to_cart` | `event_id` |
| InitiateCheckout | ✅ | ✅ | `begin_checkout` | `event_id` |
| Purchase | ✅ | ✅ (+ hashed em/ph) | `purchase` (+ optional MP) | `event_id` |

See [docs/event-deduplication.md](docs/event-deduplication.md) for the common
mistakes this avoids (double Purchase, missing `event_id`, wrong currency,
unhashed phone formats).

## Run the demo

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve
```

Open the store, view a product, add to cart, check out with the prefilled
demo details, then visit **`/tracking-log`**.

With placeholder credentials the demo runs in **simulated mode**: payloads are
built and logged exactly as they would be sent, but nothing leaves the server.

## Use your own Pixel

Set these in `.env` (never commit real values):

```dotenv
META_PIXEL_ID=your-pixel-id
META_CAPI_ACCESS_TOKEN=your-capi-access-token
META_TEST_EVENT_CODE=TESTxxxxx        # from Events Manager > Test Events
GTM_CONTAINER_ID=GTM-XXXXXXX          # optional
GA4_MEASUREMENT_ID=G-XXXXXXXXXX       # optional
GA4_API_SECRET=your-ga4-api-secret    # optional, for Measurement Protocol
GA4_MEASUREMENT_PROTOCOL=false
META_CAPI_QUEUE=false                 # true = send via queue job
```

### Verify in Test Events

1. Events Manager → your dataset → **Test Events** → copy the test code into
   `META_TEST_EVENT_CODE`
2. Browse the demo store and complete a checkout
3. Each event appears twice (Browser + Server) with a **Deduplicated** badge
   in Test Events — that badge is the proof the setup is correct
4. Remove the test code before going live

## Tests

```bash
php artisan test
```

12 tests (unit + feature) cover: identical browser/server `event_id`, hashing normalisation
(email case/space, BD phone formats), CAPI payload structure with a mocked
Graph API, Purchase value/currency/content_ids, GA4 dataLayer structure,
simulated mode making no network calls, and checkout surviving a Meta API
failure. GitHub Actions runs the suite on every push.

## Stack

Laravel 13 · PHP 8.3 · SQLite (demo/tests) · Blade · PHPUnit · GitHub Actions

## About

Built by **Abu Sayd** — PHP & Laravel developer, e-commerce systems specialist,
founder of Laravel Doctor and Koyra Bazar (Dhaka, Bangladesh).
[Website](https://webdevloper.koyrabazar.com) ·
[LinkedIn](https://www.linkedin.com/in/abu-sayd-arju) ·
[Fiverr](https://www.fiverr.com/abusaydarju)

Demo data is fake. No real Pixel IDs, tokens, customers or orders are included.
