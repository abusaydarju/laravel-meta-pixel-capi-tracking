# Event deduplication: browser Pixel + Conversions API

Sending the same conversion from the browser and the server is deliberate.
The browser event is rich (cookies, real user agent) but fragile — ad
blockers, iOS App Tracking Transparency and closed tabs lose a large share
of it. The server event is reliable but needs help matching the user.
Together, deduplicated, they give Meta one accurate conversion with the best
match quality.

## The rule

Meta deduplicates on the pair **(`event_name`, `event_id`)**:

- Browser: `fbq('track', 'Purchase', {...}, {eventID: 'unique-id'})`
- Server: `{ "event_name": "Purchase", "event_id": "unique-id", ... }`

Same name + same ID within Meta's dedup window → counted once, signals merged.
Different IDs → counted twice, and your Ads Manager revenue inflates.

In this demo `TrackingService::track()` generates one UUID per event and
hands it to both sides, so the pair can never drift apart.

## Common mistakes (from real debugging)

1. **Double Purchase** — Pixel fires on the thank-you page, CAPI fires on
   order creation, but each generates its own ID (or none). Symptom: Ads
   Manager shows roughly 2× real orders. Fix: generate the ID once, share it.
2. **Missing `eventID` on the browser side** — `fbq('track', 'Purchase', {...})`
   without the fourth argument cannot be deduplicated at all.
3. **Purchase on page refresh** — thank-you page re-fires on reload. Guard
   with a session/order flag, or accept that dedup only helps if the ID is
   stable per order (e.g. derived from the order ID).
4. **Wrong or missing currency/value** — `value` as a string, currency
   lowercase or absent, or value in poisha instead of taka. Meta then
   optimises on garbage. Always send numeric value + ISO currency (`BDT`).
5. **Unhashed or badly normalised phone** — CAPI expects SHA-256 of
   digits-only international format. `01700000000`, `+880 1700-000000` and
   `8801700000000` must all hash from `8801700000000`, otherwise advanced
   matching silently fails.
6. **No `_fbp`/`_fbc`** — without the click/browser cookies the server event
   matches poorly. Forward them from the request on every event.
7. **Testing on live data** — verifying without a `test_event_code` pollutes
   the dataset you optimise ads on. Use Events Manager → Test Events.
8. **Tracking breaking checkout** — a synchronous CAPI call that throws can
   fail an order. Catch, log, queue; never block the customer.

## Verifying

Events Manager → Test Events shows each event with its source
(Browser/Server). A correct setup shows both copies with a
**Deduplicated** indicator. If you see two separate Purchase events with no
dedup badge, the IDs do not match — check the browser `eventID` first.
