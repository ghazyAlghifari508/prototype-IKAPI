# PIC Assignment — Ghazy Nabil Al Ghifari

> Branch: `ghazy` · Assignment version: B11. Read root `AGENTS.md` first. Source code is the source of truth; this document scopes work, it does not implement it.

## 1. Official Scope

- **PIC:** Ghazy Nabil Al Ghifari
- **Branch:** `ghazy`
- **Assigned UC:** UC-11, UC-12, UC-13, UC-14, UC-15, UC-16
- **Domain:** Checkout, payment, Midtrans, totals, deadlines, payment/order status
- **Out of scope:** Cart CRUD (Falih), library/invoice implementation (Devina), purchase history display (Aprila), publisher finance (Dimas), catalog prices (Vayola/Dimas).

## 2. Use Case Requirements

| UC | Official description | Required backend behavior | Current status |
|---|---|---|---|
| UC-11 | Membuat order | Server-side cart validation, order + item snapshots, status awaiting_payment. | Browser simulation. |
| UC-12 | Memilih metode pembayaran | Persist/attach method to payment attempt; validate supported methods. | Label in memory. |
| UC-13 | Memproses pembayaran digital (Midtrans) | Sandbox gateway integration + verified callback; no client-only success. | Not implemented. |
| UC-14 | Total pembayaran & batas waktu | Server-side totals/deadline from canonical data. | Client totals/static countdown. |
| UC-15 | Status pembayaran | Payment attempt status from backend; mapping internal vs gateway. | 4 visual states only. |
| UC-16 | Status pesanan digital | Order status query owned by buyer. | Fixture. |

## 3. Feature Boundaries

**In scope:** Checkout, order creation, payment attempts, Midtrans sandbox, webhook verification, status sync, payment UI wiring.

**Explicitly out of scope:** Cart CRUD (Falih), library/invoice implementation (Devina), purchase history display (Aprila), publisher finance (Dimas), catalog prices (Vayola/Dimas).

## 4. Current Implementation Status

| Area | Actual current state | Missing business implementation |
|---|---|---|
| Cart/checkout page | `Cart\CartPageController`, `resources/views/buyer/checkout/cart.blade.php`, partials, `resources/js/ikapi/cart/*`, `resources/js/ikapi/checkout/*` | Checkout order/payment backend |
| Orders/payments | Models `Order`, `OrderItem`, `Payment`, `PaymentNotification`; B8 data | Creation, gateway, verification, fulfillment |
| Routes | `routes/web/cart.php` exists; no checkout/payment routes | Add approved routes only in phase |
| Contracts | B3 `contracts/{cart-checkout,checkout-orders,payment-fulfillment,payment-gateway}.md` | Implement per contract |

B9 shared identity/layout/routes are available. Demo modules run only when `App\Support\Frontend\DemoPreview::enabled()` is true; production is hard-off. Do not treat fixtures/localStorage as authoritative after integration.

## 5. Shared Foundation Dependencies

- **Models/relationships:** `Cart`, `CartItem`, `Book`, `Order`, `OrderItem`, `Payment`, `PaymentNotification`, `BookEntitlement`, `PublisherEarning`; relations `Order::items/payments`, `Payment::notifications`, `OrderItem::earning`
- **Enums:** `OrderStatus`, `PaymentStatus`, `EntitlementStatus`, `EarningStatus`
- **Authentication:** B6 session (`POST /masuk`, `POST /keluar`, `auth`, `active`).
- **Authorization:** `CartPolicy`, `OrderPolicy`, `PaymentPolicy`, `OrderItemPolicy`
- **Shared utilities:** `resources/js/ikapi/shared/http.js`, `form-errors.js`, `notifications.js`, `session-context.js`; `x-ikapi.form-field`; session-aware layouts.
- **Contracts:** B3 C-07/C-08/C-09/C-10/C-11/C-12; B8 COM/CART; B9 cart-checkout boundary doc.
- **Development scenarios:** CART-01..04/06, COM-01..COM-10, LIB-09, payment retry/expiry; synthetic payments only.

Do not add migrations/models/enums/auth/authz/seeders for these.

## 6. Actual Source Code Entry Points

| Route / file | Actual implementation | Status |
|---|---|---|
| `GET /keranjang` `cart` | `Cart\CartPageController@index` | IMPLEMENTED page |
| Cart items partial | `resources/views/partials/buyer/cart/items.blade.php` | Falih-owned |
| Checkout summary | `resources/views/partials/buyer/cart/summary.blade.php` | IMPLEMENTED demo |
| Payment overlay | `resources/views/partials/buyer/checkout/payment-modal.blade.php` | IMPLEMENTED demo |
| Cart JS handoff | `resources/js/ikapi/cart/cart.js` event `ikapi:cart:checkout-requested` | IMPLEMENTED demo |
| Checkout JS | `resources/js/ikapi/checkout/checkout.js` | IMPLEMENTED demo |
| Payment JS | `resources/js/ikapi/checkout/payment.js` | IMPLEMENTED simulation |
| Checkout/payment endpoints | planned `POST /keranjang/checkout`, payment routes | PLANNED (B3 C-09/C-10) |

## 7. File Ownership

**Owned / primary:** `resources/views/partials/buyer/cart/summary.blade.php`, `resources/views/partials/buyer/checkout/payment-modal.blade.php`, `resources/js/ikapi/checkout/*`, future `app/Http/Controllers/Checkout/*`, `routes/web/checkout-payment.php`, checkout/payment tests.

**Shared/coordinate:** `Cart\CartPageController`, `resources/views/buyer/checkout/cart.blade.php` composition, `resources/js/ikapi/cart/cart.js` (Falih), `app/Models/Order*`, `Payment*`, policies, routes registration, shared JS.

**Protected:** migrations, `app/Models`, `app/Enums`, middleware, policies, `routes/web.php` registration, layouts/header/sidebar, `app.js`/shared JS, setup scripts, lockfiles, test isolation. See `02-file-ownership-matrix.md` and `04-shared-foundation-change-policy.md`.

## 8. Cross-PIC Integration Contracts

| Dependency | Provider | Contract / source | Consumer responsibility |
|---|---|---|---|
| Cart ownership/data | Falih | C-07/C-08 | Consume server cart; no second store |
| Book price/availability | Dimas/Vayola | B3 C-04/C-08 | Server recomputes; never trust browser total |
| Entitlement grant | Devina | C-12/C-13 | Ghazy finalizes paid; one entitlement authority |
| Earnings | Dimas | C-17 | Earnings from paid order items only |
| History/invoice | Aprila/Devina | C-15/C-16 | Consume canonical orders/payments |

Do not create a second authority for cart, order, payment, entitlement or financial records. If a contract is missing, document the blocker instead of inventing a parallel implementation.

## 9. Development Accounts and Scenarios

Gunakan `buyer.a@example.test`/`buyer.b@example.test`; carts A/B; COM-01 pending, COM-03 failed, COM-04 expired, COM-06 retry, COM-07 multi-publisher, COM-08 other buyer. Jangan menganggap synthetic paid = Midtrans success.

Accounts/passwords: `docs/backend/development-data/04-development-accounts.md` (password from local `.env`, never committed). Scenarios: `docs/backend/development-data/05-scenario-catalog.md`.

## 10. Implementation Roadmap

Execute **one phase at a time**; do not start the next phase without explicit instruction. Each phase must leave the repository coherent and tests runnable.

### G1 — Checkout contract + cart consumption preflight

- **Objective:** Verify B3 contract and implement server-side purchasable-cart query consumption boundary.
- **Prerequisites:** Falih cart query available or B8 seeded cart; B7 middleware.
- **Related UC:** UC-11
- **Files to inspect:** `docs/backend/architecture/contracts/cart-checkout.md`, `Cart` models, cart resources/views/partials/JS, B8 carts.
- **Allowed changes:** Checkout controller area, tests; cart read service only if approved.
- **Tasks:** Define exact C-08 query/result shape per contract; select item IDs; verify ownership/availability/server price; no order yet.
- **Integration dependencies:** Falih C-08; do not build second cart.
- **Required tests:** Empty/invalid/selected cart; cross-buyer cart denied; server price not payload.
- **Acceptance:** Checkout can obtain validated server cart without mutation.
- **Deliverable:** Contract-aligned checkout preflight + tests.
- **Out of scope:** Order creation/payment.

### G2 — Server-side order creation

- **Objective:** Create order + items idempotently with snapshots/totals.
- **Prerequisites:** G1; DB transaction; approved fee rule (D-12 placeholder 0).
- **Related UC:** UC-11/14
- **Files to inspect:** `Order`, `OrderItem`, `orders` migration, C-09, B8 orders/totals.
- **Allowed changes:** Checkout action/service, request, route, tests.
- **Tasks:** Revalidate in transaction; consume selected items; snapshot title/slug/price/publisher; total=subtotal-discount+fee; unique reference; idempotency key; consume cart items per contract.
- **Integration dependencies:** Cart consume policy; fee D-12.
- **Required tests:** Total formula, cross-owner, unavailable book, duplicate idempotency, rollback, snapshots.
- **Acceptance:** Consistent order/items; browser total ignored; no unpaid entitlement.
- **Deliverable:** Checkout endpoint + tests.
- **Out of scope:** Payment.

### G3 — Midtrans sandbox + gateway boundary

- **Objective:** Configure sandbox and a single gateway service behind approved contract.
- **Prerequisites:** G2; official Midtrans docs; credentials local only; architecture review.
- **Related UC:** UC-13
- **Files to inspect:** `docs/backend/architecture/contracts/payment-gateway.md`, `config/services.php`, env template, payment models.
- **Allowed changes:** Payment service/contract, config (approved), tests with fake gateway.
- **Tasks:** Implement `PaymentGateway` boundary; create sandbox transaction server-side; no client key in repo; no production credentials.
- **Integration dependencies:** External sandbox; D-09 field mapping verification.
- **Required tests:** Gateway fake success/failure/timeout; config redaction.
- **Acceptance:** No direct SDK calls from controllers; secrets safe; fake used in tests.
- **Deliverable:** Gateway integration boundary + tests.
- **Out of scope:** Webhook/frontend.

### G4 — Payment initiation, methods, deadline & UI wiring

- **Objective:** Create payment attempts, methods, expires_at and server-driven UI states.
- **Prerequisites:** G3; order status; approved methods/expiry.
- **Related UC:** UC-12/14/15
- **Files to inspect:** Payment model/migration, payment partial/JS, contracts C-10.
- **Allowed changes:** Payment controller/service/routes/views/JS/tests.
- **Tasks:** One attempt per action; unique merchant ref; amount=order total; method validation; deadline; UI reads server state; countdown uses server expires_at.
- **Integration dependencies:** G3; D-13/G-28 expiry decisions.
- **Required tests:** Amount mismatch; invalid method; pending/failed/expired/cancelled; ownership; retry creates new attempt.
- **Acceptance:** Payment state server-authoritative; retries preserve history.
- **Deliverable:** Payment initiation + UI + tests.
- **Out of scope:** Notification processing.

### G5 — Verified notification handling

- **Objective:** Handle gateway callback/verification with authenticity, amount/reference checks and dedupe.
- **Prerequisites:** G4; webhook route/CSRF exception approved; raw status mapping.
- **Related UC:** UC-13/15
- **Files to inspect:** `PaymentNotification` unique payload_hash, contracts C-11, routes.
- **Allowed changes:** Webhook controller/service/route/tests.
- **Tasks:** Verify signature; verify amount/reference/order; unique payload hash; normalize status; reject invalid; no session auth.
- **Integration dependencies:** Midtrans docs; D-09.
- **Required tests:** Valid/invalid signature, duplicate, out-of-order, amount mismatch, unknown reference.
- **Acceptance:** Duplicate/invalid callbacks produce no duplicate effects.
- **Deliverable:** Webhook/verification + tests.
- **Out of scope:** Fulfillment business finalization.

### G6 — Idempotent fulfillment & downstream records

- **Objective:** Mark paid once and trigger canonical entitlements/earnings per contracts.
- **Prerequisites:** G5; Devina/Dimas contracts; transaction design.
- **Related UC:** UC-13/16
- **Files to inspect:** B3 fulfillment contract, `BookEntitlement`, `PublisherEarning`, order status.
- **Allowed changes:** Fulfillment service/action, tests.
- **Tasks:** Single DB transaction; payment/order guards; one entitlement per user/book; one earning per item; rollback all on failure; only this fulfillment transaction may write entitlement/earning rows (no library/reporting grant); no duplicate/parallel implementations.
- **Integration dependencies:** Devina entitlement contract; Dimas earnings; D-18.
- **Required tests:** Paid once; duplicate notification no extra rows; rollback; failed/expired no entitlement.
- **Acceptance:** Atomic, idempotent, canonical downstream records; Ghazy is the only entitlement/earning writer; duplicate callbacks add no rows.
- **Deliverable:** Fulfillment + integration tests.
- **Out of scope:** Invoice/library UI.

### G7 — Order status, lifecycle tests & handoff

- **Objective:** Complete order status/history source and payment security/handoff.
- **Prerequisites:** G1–G6.
- **Related UC:** UC-16
- **Files to inspect:** Order queries/policy, orders page consumption.
- **Allowed changes:** Order status read controller/tests, handoff.
- **Tasks:** Expose own order/payment status; expiry/retry semantics; document contract for Aprila/Devina/Dimas; run security tests.
- **Integration dependencies:** Aprila display; D-17 refund unresolved.
- **Required tests:** Ownership, status mapping, no cross-buyer, expiry, retry, no duplicate paid attempt.
- **Acceptance:** Status queries authorized/canonical; handoff complete.
- **Deliverable:** Status API/page data + handoff.
- **Out of scope:** Refund implementation.


## 11. Testing Requirements

- Cart selection ownership/availability; server price.
- Order totals/snapshots/idempotency/rollback.
- Payment amount/method/deadline/retry.
- Webhook signature/duplicate/out-of-order.
- Fulfillment atomic uniqueness.
- Order status ownership.

Use Pest/PHPUnit and the B4 test database guard. No SQLite substitution, no weakened assertions, no fabricated results. Report `PASSED/FAILED/NOT EXECUTED/BLOCKED`.

## 12. Acceptance Criteria

- Buyer only checks out own valid cart.
- Server computes totals.
- Midtrans sandbox transaction works; status verified server-side.
- Duplicate callbacks no duplicate effects.
- Failed/expired no entitlement.
- Paid fulfillment canonical; invoice/library/finance consume records.
- UI preserved; no secrets.

A UC is complete only when the behavior is implemented, authorized, persisted/read correctly, tested, and the UI uses authoritative server state. Page render/build/seed alone is not completion. Statuses: `IMPLEMENTED`, `VERIFIED`, `READY FOR INTEGRATION`, `INTEGRATION VERIFIED`, `BLOCKED`.

## 13. Forbidden Changes

- Mengubah migration/schema, model/enum relationship, middleware, policy, atau auth mechanism.
- Membuat migration/model/auth/authz/seeder/checkout/payment implementation independen.
- Mengubah URL/nama route/middleware shared atau memindahkan route keluar dari middleware group.
- Mengubah layout/header/sidebar/visual design/prototype HTML.
- Menambah dependency, SDK Midtrans, Docker, Breeze, React/Vue/Inertia.
- Commit/push/merge/rebase/reset/force push/stash/branch deletion/distribusi foundation.
- Menjalankan migrate:fresh/refresh/reset/db:wipe pada database development/shared.
- Menaruh credential/secret di source/docs/log atau memakai data customer/bank nyata.
- Mengklaim feature selesai tanpa test/verifikasi aktual atau memakai dummy success saat backend gagal.
- Mengimplementasikan ulang cart CRUD atau membuat cart/localStorage store kedua.
- Memberikan entitlement/earning dari client callback atau simulasi.
- Mengarang platform fee/commission.

## 14. Integration Handoff Requirements

Gunakan `07-feature-handoff-template.md`. Sertakan provider/consumer contract, test evidence, shared change requests, remaining blockers.

## 15. Unresolved Requirements

- D-12 fee; D-13 withdrawal minimum not relevant but expiry; D-18 earning availability; D-09 gateway mapping; retry/refund D-17; Midtrans credentials.

## Commands (B10)

```powershell
- Environment check: `powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\check-environment.ps1`
- Setup: `powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\setup-local.ps1`
- Seeding: `php artisan db:seed --class=DevelopmentSeeder` (after local `DEVELOPMENT_SEED_*` config)
- Run: `php artisan serve` + `npm run dev`
- Tests: `php artisan test` (disposable `ikapi_marketplace_test`)
```
