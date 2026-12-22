# Changelog

## 1.0.0 — 2026-12

First release, covering the whole `/v1` API (API version `2026-10-01`).

- Package `chekit/chekit-php`, namespace `Chekit\` (main class `Chekit\ChekitClient`).

- Services: receipts, returns, HDMs, products (including bulk upsert), webhook endpoints, events, reference data, eMark.
- Typed objects chosen by the `object` field; unknown fields stay readable.
- Automatic `Idempotency-Key` on every POST, reused across retries.
- Retries on 429/5xx and network errors, honouring `Retry-After`.
- Cursor auto-pagination via `iterate()`.
- `Webhook::constructEvent()` with timestamp tolerance and multi-secret rotation.
- Typed exceptions carrying `code`, `request_id`, field errors and SRC codes.
- Built-in PSR-18 cURL client; any PSR-18 client can replace it.
