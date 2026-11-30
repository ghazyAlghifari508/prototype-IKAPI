# G4 Handoff — Payment Initiation, Methods, Deadline & UI Integration

## A. Implementation summary

G4 adds buyer-owned payment initiation with one reserved pending attempt per order, a stable merchant reference, gateway invocation after the local commit, scoped Snap-session storage, buyer-owned payment status, and Snap.js wiring. No webhook, settlement processing, entitlement, earning or order-paid transition exists.

| Item | Actual |
|---|---|
| Branch | `ghazy` |
| Starting commit | `74aa985b4f0049eff40b66eba7083b44d7822883` (G3) |
| Created | `app/Exceptions/Checkout/PaymentException.php`, `app/Services/Payments/{InitiatePayment,PaymentSessionStore}.php`, `app/Http/Requests/Checkout/InitiatePaymentRequest.php`, `app/Http/Controllers/Checkout/PaymentController.php`, `tests/Feature/Payments/PaymentInitiationTest.php`, this handoff |
| Modified | `routes/web/checkout-payment.php` (2 routes), `tests/Feature/Transition/fixtures/route-baseline.json` (2 routes), `resources/js/ikapi/checkout/{payment,checkout}.js`, `resources/views/partials/buyer/checkout/payment-modal.blade.php` (Snap.js script) |
| Reused | G1 query, G2 order persistence, G3 `PaymentGateway`/`MidtransPaymentGateway`, models/policies/middleware |

## B. Payment initiation contract

| Endpoint | Middleware | Purpose |
|---|---|---|
| `POST /keranjang/pembayaran` (`payment.store`) | `auth, active, role:buyer` | Reserve attempt + call gateway |
| `GET /keranjang/pembayaran/{payment}` (`payment.show`) | same | Buyer-owned local payment state |

Request: `{ order_id: int, method: string, idempotency_key?: string }`. Amount, currency, buyer and references are never accepted from the browser.
Response data: `payment_id`, `order_id`, `order_reference`, `merchant_reference`, `method`, `status`, `amount`, `currency`, `order_payment_expires_at`, `expires_at`, `server_time`, `resumed`, `processing`, `session{available,token,redirect_url}`.
Errors: `order_not_payable` 409, `invalid_method` 422, `payment_in_progress` 409, `not_found` 404, `gateway_unavailable` 502; framework 401/403/422 for auth/middleware/validation.
Payable order: persisted, buyer-owned, `awaiting_payment`, deadline not elapsed, total > 0, IDR, no paid payment, no other active pending attempt.

## C. Attempt persistence

- Phase A (transaction): lock buyer-owned order row → revalidate → find existing pending attempt or create exactly one `Payment` with `provider=midtrans`, `status=pending`, `amount=orders.total`, `currency=IDR`, method, and server-generated reference.
- Merchant reference: `<order reference>-Pnn` (sanitized), max 50 chars, unique; collision retried under the order lock.
- Phase B: gateway call after commit.
- Phase C: store Snap token/redirect in scoped cache; no fabricated transaction id/status/expiry.
- Existing active attempt with the same method resumes; different method returns `409 payment_in_progress`; no second gateway creation.
- Lock order: order row, then existing payments; gateway network call outside the transaction.

## D. Session resumption

- Storage: Laravel cache key `payment-session:{payment_id}`, TTL bounded by the order deadline (60s–2h), holds token, redirect URL, merchant reference and stored-at.
- Same attempt returns the same token/reference without another Snap creation.
- Cache miss → `202` `processing` with `session.available=false`, payment kept pending; never treated as failed and never replaced automatically.
- Limitation: cache eviction/restart loses resumption; a durable token column would need an approved additive migration.

## E. Payment methods

| UI | Internal | Snap |
|---|---|---|
| qris | qris | other_qris |
| va-bca | va_bca | bca_va |
| va-mandiri | va_mandiri | echannel |
| va-bni | va_bni | bni_va |
| va-bri | va_bri | bri_va |
| shopeepay | shopeepay | shopeepay |
| credit_card | credit_card | credit_card |

One mapping source (`MidtransPaymentGateway::METHOD_MAP`). UI `va-*` identifiers are normalized in JavaScript. Unsupported/disabled methods are rejected before any gateway call. Actual merchant-enabled channels are not assumed; only the smoke-tested method is verified.

## F. Deadline semantics

- Order deadline remains the G2 temporary `now + 24h` policy.
- Snap/gateway expiry is **not** configured in G3/G4; no fabricated expiry is persisted (`expires_at` stays null unless provider evidence exists).
- UI countdown uses `order_payment_expires_at` + `server_time` offsets, never a hardcoded 23:59:58 and never mutates the database.
- Final order deadline, Snap expiry and late-settlement policy remain open decisions.

## G. Frontend integration

- Snap.js Sandbox script is rendered only when a client key is configured and production is off; Server/Signature keys never reach the browser.
- `payment.js` calls `POST /keranjang/pembayaran`, opens `snap.pay(token, …)`; callbacks show pending/verification-needed/error only — never verified success.
- `checkPaymentStatus()` reads the buyer-owned local status endpoint.
- Closing Snap preserves the attempt; `?payment={id}` resumes a buyer-owned session.
- `checkout.js` accepts a real order context via `window.IkapiCheckout.setOrderContext(order)`, renders titles/prices with `textContent`, and uses the demo reference only in preview mode without a real order.
- Remaining: Falih's persisted cart IDs and G2 checkout UI wiring are not complete, so the full browser cart→order→pay flow cannot yet be exercised; demo QA success controls are hidden from real payment contexts but the preview-only demo remains for design verification.

## H. Failure and recovery

- Definitive gateway rejection → payment `failed`, order remains `awaiting_payment`, `502 gateway_unavailable`.
- Timeout / 5xx / 429 / duplicate reference → payment stays `pending`, `202` processing with no new reference and no automatic retry.
- Provider status not found is not used in G4 status mutation and never means failed.
- Method switching while an attempt is active is rejected (`payment_in_progress`); no local cancellation is presented as provider-side closure.

## I. Test evidence

| Check | Command | Result |
|---|---|---|
| Focused G4 | `php artisan test tests/Feature/Payments/PaymentInitiationTest.php` | PASSED — 22 tests, 110 assertions |
| G3 regression | `php artisan test tests/Feature/Payments` | PASSED — 55 tests |
| Full suite | `php artisan test` | **PASSED — 429 tests, 2219 assertions** |
| PHPStan | `vendor/bin/phpstan analyse` | PASSED — 0 errors |
| Pint | `vendor/bin/pint --test` | PASSED |
| Vite build | `node node_modules/vite/bin/vite.js build` | PASSED (2.57s) |
| Concurrency | parallel HTTP requests | NOT EXECUTED (documented) |

## J. Sandbox evidence

Actual G4 service call (not a bypass script) against Midtrans Sandbox with a persisted seeded order:

```text
Order: DEV-ORD-0003 (total 38000 IDR, buyer.a@example.test)
Payment: 632, reference DEV-ORD-0003-P02, status pending, amount 38000 IDR
Session: available, Snap token length 36, redirect host app.sandbox.midtrans.com
Resume: same payment id/reference/token, resumed=true, no new provider session
Order: still awaiting_payment, paid_at null; entitlements unchanged
```

The PHP CLI needed `-d curl.cainfo=<Git ca-bundle>` for outbound TLS; TLS verification stayed enabled (machine setting, no repository change). No browser UI was exercised.

## K. G5 integration requirements

- Locate payment by unique `payments.merchant_reference`; load its `order`.
- Authoritative amount = `payments.amount` and `orders.total`; never re-read catalog price.
- Use G3 `fetchStatus(merchant_reference)` and `verifyNotification(payload)`.
- Persisted states: `payments.status` (`pending/failed/...`), `orders.status` (`awaiting_payment/...`), `payments.gateway_status` (raw/error code), nullable expiry.
- Uncertain initiation = pending payment + processing response + possibly missing cached session; do not treat as failed.
- Token availability is cache-based, not durable; reconciler may need merchant-reference lookup.
- Provider status mapping beyond G3 (deny/capture/refund/unknown, late settlement) and out-of-order notifications remain G5 decisions.

## L. Readiness

**READY FOR G5 WITH NON-BLOCKING LIMITATIONS.**

Separate status: backend source ready; automated tests ready; Sandbox initiation verified (below); frontend Snap wiring implemented but full cart-to-order UI blocked by Falih's persisted-cart work; cross-PIC integration incomplete. No payment was marked paid and no fulfillment occurred.
