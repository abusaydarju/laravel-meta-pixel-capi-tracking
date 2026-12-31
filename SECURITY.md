# Security

- This demo ships with **placeholder credentials only**
  (`YOUR_PIXEL_ID`, `YOUR_CAPI_ACCESS_TOKEN`, …). Real Pixel IDs, CAPI
  access tokens, GTM container IDs and GA4 secrets belong in `.env`, which
  is git-ignored and must never be committed.
- Customer email/phone are normalised and **SHA-256 hashed** before leaving
  the server; raw PII is never sent to Meta or Google.
- All demo products, customers and orders are fake.
- If you find a security issue in this showcase, please use GitHub's
  private vulnerability reporting on this repository.
