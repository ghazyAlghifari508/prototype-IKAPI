# G2 Handoff — Checkout Validation & Order Persistence

## A. Implementation summary

G2 adds a transactional C-09 checkout: a server-generated quote, an idempotent order-creation endpoint, revalidation inside one MySQL transaction, immutable order-item snapshots, and consumption of only the selected cart items. No payment attempt, notification, entitlement, earning or Midtrans integration is created.

| Item | Actual |
|---|---|
| Branch | `ghazy` |
| Starting commit | `26402f230514b9b21932ffb8c5f000e563d4a754` (G1) |
| Created | `app/Exceptions/Checkout/CheckoutException.php`, `app/Services/Checkout/CheckoutQuoteService.php`, `app/Services/Checkout/CreateOrderFromCart.php`, `app/Http/Requests/Checkout/{PreviewCheckoutRequest,CreateOrderRequest}.php`, `app/Http/Controllers/Checkout/CheckoutController.php`, `routes/web/checkout-payment.php`, `tests/Feature/Checkout/{CreateOrderTest,CreateOrderRollbackTest}.php` |
| Modified | `routes/web.php` — one `require` line to register the checkout route file; `tests/Feature/Transition/fixtures/route-baseline.json` — added the two planned C-09 routes (the compatibility test still rejects any other unexpected route) |
| Unchanged | Models, enums, policies, middleware, migrations, seeders, Blade, cart JS |

## B. Checkout application contract

| Item | Actual |
|---|---|
| Preview endpoint | `POST /keranjang/checkout/preview` (`checkout.preview`) |
| Create endpoint | `POST /keranjang/checkout` (`checkout.store`) |
| Middleware | `auth`, `active`, `role:buyer` |
| Request (preview) | `selected_book_ids[]` (optional) |
| Request (create) | `quote_id`, `idempotency_key` (`^[A-Za-z0-9._-]+$`, max 64), `selected_book_ids[]` (optional) |
| Service | `App\Services\Checkout\CreateOrderFromCart::execute(User $buyer, string $quoteId, string $idempotencyKey, ?array $selectedBookIds = null): array{order: Order, existing: bool}` |
| Success | `{ok:true,data:{order_id,reference,status,items[],subtotal,discount_total,service_fee,total,currency,payment_expires_at,existing_order_id}}` |
| Errors | `{ok:false,code,message,details}` for 409 (`cart_empty`, `invalid_items`, `price_changed`, `checkout_conflict`); framework 401/403/422 for auth/middleware/validation |

## C. Transaction behavior

- One `DB::transaction(..., attempts: 3)` covers quote validation, cart-row lock, cart-item row locks, G1 revalidation, order/order-item persistence and cart consumption.
- G1 `preview()` is reused inside the same transaction; its nested transaction is a savepoint, so no stale snapshot.
- Locks: `carts` row first, then `cart_items` rows in id order; book rows are read only.
- Selected cart items are deleted individually via the model (events/row checks), then the transaction commits.
- Any exception rolls back order, items and cart consumption; no partial state.
- Idempotent retry returns the existing owned order before revalidation (cart may already be empty).

## D. Monetary semantics

| Field | Formula |
|---|---|
| `order_items.unit_price` | original `books.price` |
| `order_items.discount_amount` | `(unit_price − effective_unit_price) × quantity` |
| `order_items.subtotal` | `effective_unit_price × quantity` |
| `orders.subtotal` | Σ order-item subtotal (net, discount applied once) |
| `orders.discount_total` | `0` (no additional order-level discount yet) |
| `orders.service_fee` | `0` (D-12 not decided) |
| `orders.total` | `subtotal − discount_total + service_fee` |
| `currency` | `IDR` |
| `platform_fee_amount`, `publisher_earning_amount` | `null` (D-12 unresolved) |

Rounding follows G1: integer division/truncation; canonical data divides exactly. Fractional-discount policy remains an open decision before non-divisible prices are allowed.

## E. Idempotency

- Preview allocates a quote (`session['checkout.quotes']`, 15 minutes, max 5) and a stable server-generated daily reference (`IKP-YYYYMMDD-NNN`) under a row lock.
- The first create call binds the client `idempotency_key` to the quote; a different key on the same quote is rejected (`409 checkout_conflict`).
- Same quote + same key retry (including lost response after commit) returns the existing owned order with `existing_order_id`.
- Same quote + different explicit selection → `409 checkout_conflict`.
- Another buyer's quote id is invisible (`409 checkout_conflict`); order lookup is always buyer-scoped.
- Unique `orders.reference` protects against concurrent duplicate inserts; the loser would hit the unique constraint and the retry path returns the existing order.
- **Not executed:** true parallel-request race tests. The environment has no parallel MySQL test runner; sequential idempotency and row-lock/unique-constraint design are tested, race behavior is unverified.

## F. Order deadline

- `orders.payment_expires_at = now + 24 hours` (UTC) as a temporary local/testing rule; OrderFactory already used `addDay()`.
- No approved production expiry policy (D-06/G-28); G3/G4 must not treat this as final Midtrans expiry.

## G. Frontend integration

- Not integrated. The cart page is still fixture-rendered and `cart.js` sends presentation IDs (`data-id` 1/2), not persisted `book_id`s; wiring it would require Falih's canonical cart UI.
- No `Math.random()` order references or fake payment data were added.
- Backend preview/create endpoints are ready for G3/G4 wiring.

## H. Test evidence

| Check | Command | Result |
|---|---|---|
| G2 focused | `php artisan test tests/Feature/Checkout` | PASSED — 54 tests, 226 assertions (27 G1 + 27 G2) |
| HTTP creation | `CreateOrderTest` | 25 passed |
| Rollback | `CreateOrderRollbackTest` | 2 passed: order-item failure and cart-consumption failure both leave zero orders/items and intact cart |
| Full suite | `php artisan test` | **PASSED — 374 tests, 2052 assertions** |
| PHPStan | `vendor/bin/phpstan analyse` | PASSED — 0 errors |
| Pint | `vendor/bin/pint --test` | PASSED |
| Concurrency | parallel same-key / same-cart | NOT EXECUTED |
| Browser QA | — | NOT EXECUTED (phase scope) |

## I. G3 requirements

- Obtain a payable order: `Order::query()->where('buyer_user_id',$user->id)->where('status', OrderStatus::AwaitingPayment)`.
- Amount source: persisted `orders.total` (never recompute from catalog).
- Currency: `orders.currency` (`IDR`).
- Deadline: `orders.payment_expires_at`; gateway attempt expiry is separate.
- Ownership: always scope to the authenticated buyer and `OrderPolicy`.
- Eligible status: `awaiting_payment` only.
- Remaining decisions: D-12 commission/fee (currently 0/null), final order-expiry policy, Midtrans status mapping (D-09), fractional discount rounding.

## J. Readiness decision

**READY FOR G3 WITH NON-BLOCKING LIMITATIONS.**

G3 can build payment initiation on persisted awaiting-payment orders immediately. Limitations: cart UI + persisted-ID handoff not integrated, parallel concurrency unverified, and fee/rounding/expiry policies still pending. No Midtrans work was started.
