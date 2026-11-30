# B12 / 12 — Payment Development Handoff (branch `ghazy`)

B12 does not implement checkout, Midtrans or fulfillment. This is the verified starting point for Ghazy's G1–G7 roadmap.

## 1. Starting points verified in the foundation

| Area | Actual |
|---|---|
| Routes | `routes/web/cart.php` (cart/checkout page), `routes/web/orders.php` (history/status), `routes/web/proof.php` (development proof/status helpers) |
| Controller entry | `App\Http\Controllers\Cart\CartPageController`; checkout/payment controllers are **future Ghazy files** |
| Blade | `resources/views/buyer/checkout/cart.blade.php`, `resources/views/partials/buyer/cart/items.blade.php`, `resources/views/partials/buyer/cart/summary.blade.php`, `resources/views/partials/buyer/checkout/payment-modal.blade.php` |
| JavaScript | `resources/js/ikapi/cart/cart.js` (Falih), `resources/js/ikapi/checkout/checkout.js`, `resources/js/ikapi/checkout/payment.js` (Ghazy), shared `resources/js/ikapi/shared/{http,form-errors,notifications,session-context}.js` |
| Cart handoff | Selected items and ownership are represented by the cart/cart-item models and the separate checkout module; no duplicate authoritative cart store |
| Auth | Real B6 session identity + `active` middleware |
| Models | `Cart`, `CartItem`, `Book`, `Order`, `OrderItem`, `Payment`, `PaymentNotification` |
| Enums | `OrderStatus`, `PaymentStatus` |
| Policies | `CartPolicy`, `OrderPolicy`, `PaymentPolicy` |
| Contracts | `docs/backend/architecture/contracts/{cart-checkout,checkout-orders,payment-gateway,payment-fulfillment}.md` |
| Scenarios | COM-01...COM-08 in `docs/backend/development-data/05-scenario-catalog.md`, seeded and verified in B12 |

## 2. Backend dependencies available

- Authenticated buyer via `auth` + `active` middleware.
- Account eligibility re-checked per request.
- Buyer/cart/order/payment ownership policies verified by tests.
- Integer IDR representation with order/payment amount consistency verified.
- Snapshot fields on `order_items` (book title/slug, unit price) for historical invoices.
- Canonical entitlement source: `book_entitlements` with `readBook` Gate; entitlement writes belong to Ghazy's verified fulfillment transaction only.
- Earnings source: `publisher_earnings` derived from order items; Dimas consumes.

## 3. Development scenarios ready

- Populated cart, multi-item cart, empty cart.
- Awaiting payment/pending; paid/paid; failed; expired; cancelled.
- Retryable order with three payment attempts.
- Paid multi-publisher order.
- Second-buyer orders and entitlements for ownership tests.
- Pending/failed/expired payments that must not create entitlements.

## 4. Open decisions before/while implementing

| Decision | Impact |
|---|---|
| D-09 internal <-> Midtrans status mapping | G5 status synchronization |
| D-12 platform commission/fee | G2 totals; seeded data uses zero fee and remains valid |
| Expiry and retry policy | G4/G5 |
| Midtrans sandbox credentials/account | G3 (not required for local foundation setup) |
| UC-41 ownership | Not a payment dependency |

## 5. Dependency answer

**Ghazy can start checkout development without waiting for Falih's complete cart CRUD.** Authenticated identity, cart/book models and seeded carts, order/payment models and enums, ownership policies, checkout entry views, JS separation, contracts and synthetic scenarios are available. G1 can define the server-side cart consumption boundary against the models/contract; real cart validation and multi-user flows must be re-tested when Falih's cart service lands.

## 6. First phase after distribution

Use the finalized B11 roadmap (`docs/backend/assignments/ghazy.md`): **G1 — checkout contract and cart consumption**, then G2 order persistence/totals, G3 sandbox configuration, G4 initiation/UI, G5 verified notifications, G6 idempotent fulfillment, G7 lifecycle tests/handoff.

No checkout code was started in B12.
