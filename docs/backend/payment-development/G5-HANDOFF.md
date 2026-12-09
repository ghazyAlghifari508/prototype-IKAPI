# G5 Handoff — Payment Webhook, Notification Verification & Status Synchronization

## A. Implementation summary

G5 adds the Midtrans notification webhook, deterministic notification persistence/deduplication, direct Status API verification, canonical non-paid status transitions, deferred verified-success evidence for G6, buyer-triggered status refresh, and an internal reconciliation command. No payment/order is marked paid and no entitlement or earning is created.

| Item | Actual |
|---|---|
| Branch | `ghazy` |
| Starting commit | `1980332e3fbbcf5af9f8a2474eb53ba05f4791ca` (G4) |
| Created | `app/Http/Controllers/Payment/WebhookController.php`, `app/Services/Payments/{ProcessPaymentNotification,SynchronizePaymentStatus,RefreshPaymentStatus}.php`, `app/Console/Commands/ReconcilePayments.php`, `tests/Feature/Payments/{PaymentWebhookTest,PaymentReconciliationTest}.php`, this handoff |
| Modified | `app/Services/Payments/MidtransPaymentGateway.php` (status `order_id` identity check), `app/Http/Controllers/Checkout/PaymentController.php` (refresh action), `routes/web/checkout-payment.php`, `bootstrap/app.php` (CSRF exception), `resources/js/ikapi/checkout/payment.js`, route-baseline fixture |
| Routes | `POST /webhooks/midtrans` (`webhooks.midtrans`, no auth), `POST /keranjang/pembayaran/{payment}/refresh` (`payment.refresh`, buyer + throttle:6,1) |

## B. Webhook contract

- `POST /webhooks/midtrans`, no buyer session, CSRF exempt through `validateCsrfTokens(except: ['webhooks/midtrans'])`; all checkout/payment routes keep CSRF.
- Required payload fields: `order_id`, `status_code`, `gross_amount`, `signature_key`, `transaction_status`; optional `transaction_id`, `fraud_status`, `payment_type`.
- Signature: G3 `verifyNotification()` (SHA512 with the Signature Secret Key); invalid → `401` with no business mutations and no notification row; missing secret → `503`.
- JSON-only responses (`{ok, outcome, message}`); no HTML/redirects/traces.
- Acknowledgment: processed/ignored/rejected → `200` after commit; deferred success or unfinished verification → `503`; malformed → `400`.

## C. Provider verification

- Reuses `PaymentGateway::fetchStatus()` and `verifyNotification()`.
- **G3 correction:** status responses must return `order_id` equal to the requested merchant reference, otherwise `invalid_response` (regression test added).
- Exact integer IDR parsing (`"125000.00"` → `125000`); malformed/fractional/overflow rejected.
- Equality enforced: notification gross = verified status gross = `payments.amount` = `orders.total`.
- Transaction-id conflicts rejected; local null id may adopt verified provider id.
- Success requires `settlement` (fraud null/accept) or `capture` + `accept`; challenged/denied capture is not success.
- `status_not_found`/timeouts/5xx → no state change, `503`.

## D. Persistence and deduplication

- `payment_notifications` reused: `payment_id` (nullable), `provider=midtrans`, merchant reference, received `gateway_status`, integer gross amount, `payload_hash` (SHA-256 of canonical sorted `order_id/transaction_id/transaction_status/status_code/gross_amount/fraud_status/payment_type`), `signature_verified=true`, `processing_result`, `processed_at`.
- Unique `payload_hash` is the final duplicate guard; non-`23000` errors rethrown; duplicates return idempotent `200` when already completed, `503` while deferred/unfinished.
- Unknown authenticated references are recorded with `payment_id=null`, `processing_result=ignored`, acknowledged `200`; no payments/orders are created.
- Processing results: `accepted` (pending/transitions), `ignored` (unknown/unsupported/duplicate), `rejected` (amount/reference/transaction mismatch, late-settlement conflict), `null` (deferred success evidence).
- Transaction boundary: signature + Status API call happen before the DB transaction; the transaction locks order → payment (G4 order-first protocol), revalidates, persists notification and transitions atomically.

## E. Lifecycle synchronization

- Allowed: `pending → pending`, `pending → failed`, `pending → cancelled`, `pending → expired`.
- Terminal states are never downgraded; a verified success on a terminal attempt is kept as `late_success_conflict` (payment status unchanged, raw `gateway_status=settlement`, notification `rejected`).
- Out-of-order stale pending after deferred success does not erase deferred evidence.
- Unknown/unsupported statuses preserve business state (`ignored`).
- Orders never change status from a single payment attempt outcome.

## F. Deferred finalization

Verified success keeps: `payments.status=pending`, `payments.gateway_status=<raw success>`, `payments.paid_at=null`, `orders.status=awaiting_payment`, `orders.paid_at=null`, notification `signature_verified=true` with `processing_result=null`/`processed_at=null`, `payments.last_verified_at` set. Webhook returns `503 awaiting_finalization` while G6 is absent, so provider retries and reconciliation keep evidence recoverable. C-11/C-12 sequencing conflict is therefore resolved by deferring the paid transition entirely to G6.

## G. Reconciliation

- `php artisan payments:reconcile [--payment=ID]` uses the shared `RefreshPaymentStatus` service (verified Status API + canonical synchronizer). Only provider-initiated payments (merchant reference suffix `-Pnn`) are queried; synthetic seed records are skipped and never sent to Midtrans. No notification row is created (no fake `signature_verified`).
- `POST /keranjang/pembayaran/{payment}/refresh` gives buyers the same bounded path (rate limited, owner-only) and returns persisted state plus `processing_outcome`/`deferred`.
- No scheduler is registered; queue stays `sync` locally.

## H. Frontend integration

`checkPaymentStatus()` now POSTs the refresh endpoint (not a GET mutation) and maps: `pending` + `settlement/capture` → “Pembayaran diterima, menunggu penyelesaian pesanan”; `failed` → failure panel; `expired/cancelled` → deadline panel; otherwise pending. Snap callbacks remain presentation-only. Retry/new-attempt restrictions unchanged from G4 (one active attempt).

## I. Test evidence

| Check | Command | Result |
|---|---|---|
| Webhook | `php artisan test tests/Feature/Payments/PaymentWebhookTest.php` | PASSED — 19 tests, 70 assertions |
| Reconciliation/refresh | `php artisan test tests/Feature/Payments/PaymentReconciliationTest.php` | PASSED — 7 tests, 23 assertions |
| Payments suite | `php artisan test tests/Feature/Payments` | PASSED — 82 tests, 261 assertions |
| Full suite | `php artisan test` | **PASSED — 456 tests, 2313 assertions** |
| PHPStan | `vendor/bin/phpstan analyse` | PASSED — 0 errors |
| Pint | `vendor/bin/pint --test` | PASSED |
| Vite build | `node node_modules/vite/bin/vite.js build` | PASSED |
| Concurrency | parallel identical callbacks | NOT EXECUTED (documented) |

## J. Sandbox verification

**Local signed HTTP verification (executed):** the app was served locally with the disposable MySQL test database and a payload signed with the configured Signature Secret Key (`SHA512(order_id+status_code+gross_amount+secret)`) was POSTed without any session/CSRF token:

```text
POST /webhooks/midtrans (unknown reference, settlement, 1000.00)
HTTP 200 {"ok":true,"outcome":"ignored"}
Duplicate POST -> HTTP 200 {"ok":true,"outcome":"duplicate"}

payment_notifications row:
payment_id=NULL, processing_result=ignored, signature_verified=1, gateway_status=settlement

POST /keranjang/checkout without CSRF token -> HTTP 419 (checkout remains protected)
```

This proves routing, the endpoint-specific CSRF exception, signature verification, durable notification recording and idempotent duplicate handling over actual HTTP.

**Public HTTPS webhook delivery: BLOCKED.** No public HTTPS endpoint/tunnel was available, so Midtrans Dashboard delivery and provider-generated retries were not verified. Do not claim actual provider webhook delivery.

## K. G6 prerequisites

- Locate deferred evidence: `payment_notifications` where `signature_verified=true` and `processing_result=null`, joined to `payments`/`orders`.
- Revalidate with fresh authenticated Status API evidence (reference, transaction id, amount, fraud) inside the finalization transaction.
- Then atomically: payment paid + `paid_at`, order paid + `paid_at`, canonical entitlement, canonical publisher earning, notification `processing_result=accepted`/`processed_at`.
- Keep order-first locking (order → payment → items) to match G4/G5; resolve D-12 fee and D-18 availability decisions.
- Late-settlement and conflicting-successful-attempt policies remain open.

## L. Readiness

**READY FOR G6 WITH NON-BLOCKING LIMITATIONS.**

Source and automated verification are complete; deferred evidence is durable in MySQL with a temporary `503` acknowledgment. Public Midtrans webhook delivery is not verified (no public HTTPS endpoint); concurrency is sequential-only. No fulfillment was performed.
