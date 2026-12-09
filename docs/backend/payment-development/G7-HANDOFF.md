# G7 Handoff — Order Status, Payment Lifecycle & Final Verification

## 1. Implementation summary

PIC: Ghazy Nabil Al Ghifari · Branch: `ghazy` · G1–G7 payment subsystem.

G7 completes the buyer-owned order detail/status read model, tightens session/retry lifecycle guards, and performs final regression/security verification. No new payment authority, no schema change, no frontend redesign.

## 2. UC-11–UC-16 acceptance matrix

| UC | Backend | UI | Automated tests | Sandbox evidence | Integration | Final status |
|---|---|---|---|---|---|---|
| UC-11 Membuat Order | G1/G2 implemented, verified | Checkout JS consumes G2 responses; cart UI still fixture IDs | 54 checkout tests | G4-session initiation only | Falih cart IDs pending | READY FOR INTEGRATION |
| UC-12 Metode Pembayaran | Server whitelist + persisted method | Existing modal normalizes `va-*`; Snap.js wired | Payment initiation tests | BCA VA verified | Cart→modal flow pending | READY FOR INTEGRATION |
| UC-13 Pembayaran Digital | G3 gateway, G5 verification, G6 finalizer | Callbacks verification-only | 107+ payment tests | Snap session yes; completed payment NOT EXECUTED | Public webhook pending | READY FOR REVIEW (Sandbox E2E pending) |
| UC-14 Total & Batas Waktu | Persisted total, server deadline | Server-driven countdown | Checkout/payment tests | n/a | Final expiry policy open | VERIFIED (temporary 24h policy) |
| UC-15 Status Pembayaran | G5/G6 canonical status + refresh | Status panels from server state | Webhook/reconciliation tests | Local signed webhook verified | Webhook delivery pending | READY FOR INTEGRATION |
| UC-16 Status Pesanan | **New** `orders.show` canonical query | Data contract for Aprila | 13 order/lifecycle tests | n/a | Presentation owned by Aprila | READY FOR INTEGRATION |

## 3. Architecture (actual)

- Checkout query: `App\Services\Checkout\CheckoutCartQuery` (C-08, read-only).
- Order creation: `App\Services\Checkout\CreateOrderFromCart` (C-09, quote + idempotent reference).
- Gateway: `App\Contracts\Payments\PaymentGateway` → `App\Services\Payments\MidtransPaymentGateway` (Sandbox Snap only).
- Initiation: `App\Services\Payments\InitiatePayment` + `PaymentSessionStore` (pending attempt, stable reference, cache session).
- Webhook: `App\Services\Payments\ProcessPaymentNotification` + `SynchronizePaymentStatus` (C-11, direct Status API, dedupe).
- Reconciliation: `RefreshPaymentStatus` + `payments:reconcile` + buyer `payment.refresh`.
- Finalization: `App\Services\Payments\FinalizeVerifiedPayment` (C-12) with `GrantBookEntitlement` (C-13) and `RecordPublisherEarning` (C-17A).
- Order status: **new** `App\Services\Orders\BuyerOrderQuery` + `Orders\OrderController`.

## 4. Route inventory

| Method | URI | Name | Controller | Middleware |
|---|---|---|---|---|
| GET\|HEAD | /akun/pesanan/{order} | orders.show | Orders\OrderController@show | web, auth, active, role:buyer |
| POST | /keranjang/checkout/preview | checkout.preview | Checkout\CheckoutController@preview | web, auth, active, role:buyer |
| POST | /keranjang/checkout | checkout.store | Checkout\CheckoutController@store | web, auth, active, role:buyer |
| POST | /keranjang/pembayaran | payment.store | Checkout\PaymentController@store | web, auth, active, role:buyer |
| GET | /keranjang/pembayaran/{payment} | payment.show | Checkout\PaymentController@show | web, auth, active, role:buyer |
| POST | /keranjang/pembayaran/{payment}/refresh | payment.refresh | Checkout\PaymentController@refresh | web, auth, active, role:buyer, throttle:6,1 |
| POST | /webhooks/midtrans | webhooks.midtrans | Payment\WebhookController@handle | web (CSRF-exempt endpoint only) |

Existing `GET /akun/pesanan` (`orders`) is preserved.

## 5. Database usage

`orders`, `order_items` (immutable snapshots), `payments` (attempts, raw gateway status), `payment_notifications` (digest + processing result), `book_entitlements` (one per buyer/book), `publisher_earnings` (one per order item, pending/null availability).

## 6. Payment lifecycle

- Initial: order `awaiting_payment`, payment `pending`.
- Pending + session → resume same token/reference.
- Pending + no token → recovery-needed (`202`/show `session.available=false`).
- Pending + verified settlement/capture-accept → `awaiting_finalization` (no new session; retry blocked).
- Finalized → payment/order `paid` + entitlement + earning + notification `accepted`.
- Failed/cancelled/expired → terminal attempt; new attempt allowed only if order still payable, no pending/unknown attempt, no deferred success.
- Paid order → no new attempt (`409 order_not_payable`), late/duplicate attempts cannot downgrade paid state.
- Deadline: server-side `orders.payment_expires_at` (temporary 24h); provider expiry separate; no fabricated expiry; order expiry policy not automated.

## 7. Security & transaction integrity

- Buyer ownership on every order/payment route; foreign order → 404; foreign payment → 403; guest 401; publisher/admin 403.
- Server-authoritative amount/currency/status; browser-supplied values ignored (tests).
- CSRF on all checkout/payment mutations; only `/webhooks/midtrans` exempt.
- Signature verification with Signature Secret Key; invalid → 401; direct Status API confirms state.
- Amount/reference/transaction identity equality before transitions; unknown/not-found never means failed.
- Idempotent notification digest + unique constraints + order-level locks; finalizer atomic with full rollback proven.
- **G7 corrections:** late initiation failure can no longer downgrade verified success/paid state; session tokens are no longer exposed for paid/terminal/deferred-success payments.
- Concurrency: design uses row locks/unique constraints; true parallel verification **NOT EXECUTED** (documented).

## 8. Frontend integration

Checkout/payment JS consumes real G2 responses via `window.IkapiCheckout.setOrderContext`; Snap.js Sandbox loaded only with client key; payment status refresh drives panels; success shown only when server returns `payment_status=paid` **and** `order_status=paid`. Demo references remain preview-only. Remaining: Falih persisted cart IDs; Aprila history presentation; Devina library/invoice UI.

## 9. Cross-PIC contracts

- Falih: selected persisted `book_id[]`, cart consumption, reader entitlement gate.
- Devina: paid order + snapshots + payment method/paid_at + entitlement rows (invoice eligible = paid order + one paid payment + items).
- Dimas: earnings rows (gross/fee/net/status pending/available_at null).
- Aprila: `orders.show`/list query with canonical payment selection.
- Lydia: read-only transaction evidence for monitoring.

## 10. Actual test results

| Check | Command | Result |
|---|---|---|
| Order/lifecycle | `php artisan test tests/Feature/Payments/OrderStatusLifecycleTest.php` | PASSED — 13 tests, 57 assertions |
| Checkout + payments | `php artisan test tests/Feature/Checkout tests/Feature/Payments` | PASSED — 174 tests, 670 assertions |
| Full suite | `php artisan test` | **PASSED — 494 tests, 2496 assertions** |
| PHPStan | `vendor/bin/phpstan analyse` | PASSED — 0 errors |
| Pint | `vendor/bin/pint --test` | PASSED |
| Vite build | `node node_modules/vite/bin/vite.js build` | PASSED (~0.8s) |
| Route baseline | route:list + baseline test | PASSED (orders.show added) |
| Concurrency | parallel requests | NOT EXECUTED |

## 11. Sandbox verification levels

| Level | Status |
|---|---|
| G3 Snap session creation | VERIFIED (earlier phases) |
| G4 initiation + resume | VERIFIED (live Sandbox) |
| G5 signed local webhook + dedupe | VERIFIED (local HTTP, no CSRF) |
| G5/G6 provider Status API during real success | PARTIAL — only not-found/pending states observed |
| G6 fulfillment from actual Sandbox payment | **NOT EXECUTED** (no completed simulator payment) |
| Public webhook delivery | **BLOCKED** (no public HTTPS endpoint) |
| Browser end-to-end | **NOT EXECUTED** (cart IDs pending) |

## 12. Business limitations

D-12 commission (temporary 0/snapshot), D-18 availability (pending/null), final order expiry policy, late-settlement/refund/chargeback policy, duplicate-successful-attempt policy, zero-total/duplicate-purchase rules, public webhook + simulator completion, Falih cart UI.

## 13. Demo guide

**Setup**
1. `php artisan serve` · `npm run dev` · MySQL running; synthetic accounts/seed via `php artisan db:seed --class=DevelopmentSeeder` (local only).
2. Login `buyer.a@example.test` (password from local seed configuration).

**Happy-path (backend-supported)**
1. Open `/keranjang`, choose method `va-bca`.
2. Payment attempt is persisted (`payments.status=pending`, `merchant_reference=<order>-P01`).
3. Snap Sandbox opens with the server token.
4. Complete the Sandbox simulator payment.
5. Webhook/Status API verifies; finalizer creates entitlements/earnings, order becomes paid.
6. Refresh status; success panel shows only after finalized.
7. Check DB (read-only): `SELECT status,total FROM orders WHERE reference=...; SELECT status,method FROM payments WHERE order_id=...; SELECT * FROM book_entitlements WHERE user_id=...; SELECT * FROM publisher_earnings WHERE order_item_id=...;`

**Negative demos**
- Foreign order access → 404; foreign payment → 403.
- Duplicate webhook → one fulfillment.
- Amount mismatch webhook → rejected, no effect.
- Paid order + stale expiry event → no downgrade.
- Missing token cache → recovery state, no new attempt.

**Caveats**: cart page still uses fixture IDs; full browser checkout requires Falih; public webhook requires HTTPS tunnel; no real-money payments.

**Technical talking points**: cart read-only query; server-side pricing; atomic order transaction; payments as attempts separate from orders; HTTP Basic Snap; signature + Status API verification; browser callback is not proof; single atomic finalization transaction; entitlement/earning idempotency; digest dedupe; row locks.

## 14. PR readiness

Suggested title: `feat: implement IKAPI checkout and Midtrans Sandbox payment workflow`.

Description: UC-11–UC-16 payment subsystem (G1–G7), routes above, six tables, Snap Sandbox initiation, signed webhook + reconciliation, atomic finalization with entitlements/earnings, 494-test regression, PHPStan/Pint/build; limitations: public webhook and real simulator completion pending, cart UI dependency, business decisions D-12/D-18/expiry.

## 15. Final status

**READY FOR REVIEW — CROSS-PIC INTEGRATION PENDING.**

Payment-owned implementation is complete and internally verified; final Sandbox fulfillment and browser E2E remain blocked by external prerequisites, and entitlement/earning providers need owner review.
