# B9 / 07 — Cart ↔ Checkout Integration Boundary

Primary PICs: **Falih** (cart, UC-07/09/10) and **Ghazy** (checkout/payment, UC-11..16).
This is the highest-contention frontend area in B1 `10`; B9 separates it without changing the page design.

## 1. Before B9

```text
resources/views/buyer/checkout/cart.blade.php      (one page: items + summary + payment modal + toast)
resources/js/ikapi/p6/checkout/cart.js             (one module: cart + checkout + payment simulation)
```

Both files were owned by two PICs at once.

## 2. After B9

```text
resources/views/buyer/checkout/cart.blade.php      (composition only)
├── partials/buyer/cart/items.blade.php            [Falih]   cart lines
├── partials/buyer/cart/summary.blade.php          [Ghazy]   summary + checkout CTA
└── partials/buyer/checkout/payment-modal.blade.php[Ghazy]   payment overlay + cart toast

resources/js/ikapi/
├── cart/cart.js                                   [Falih]
├── checkout/checkout.js                           [Ghazy]
└── checkout/payment.js                            [Ghazy]
```

Markup, Tailwind classes, DOM ids, data attributes, modal structure and responsive classes were moved verbatim; the only page change is `@include(...)` instead of inline blocks.

## 3. Ownership

| Responsibility | Current file | Owner | Shared contract | Remaining work |
|---|---|---|---|---|
| Cart lines render | `partials/buyer/cart/items.blade.php` | Falih | view data from `Cart\CartPageController` | server-side cart query |
| Remove / favorite | `ikapi/cart/cart.js` | Falih | `window.IkapiCart.*`, inline handler names preserved | real C-07 mutation |
| Selection / totals presentation | `ikapi/cart/cart.js` | Falih | `data-price` display only | selected-item persistence |
| Checkout summary | `partials/buyer/cart/summary.blade.php` | Ghazy | page composition | server totals from C-08 |
| Checkout CTA / handoff | `ikapi/checkout/checkout.js` | Ghazy | `ikapi:cart:checkout-requested` | POST `/keranjang/checkout` (C-09) |
| Payment methods / status panels | `ikapi/checkout/payment.js` | Ghazy | `window.IkapiCheckoutPayment` | C-10/C-11 + Midtrans |
| Payment overlay markup | `partials/buyer/checkout/payment-modal.blade.php` | Ghazy | include from cart page | replace simulation panels with server states |

## 4. Handoff contract (page-scoped)

| Item | Value |
|---|---|
| Event | `ikapi:cart:checkout-requested` |
| Publisher | `resources/js/ikapi/cart/cart.js` (`window.IkapiCart.requestCheckout()`) |
| Consumer | `resources/js/ikapi/checkout/checkout.js` |
| Payload | `{ items: [{ id, title, price }] }` |
| Meaning | selected cart line identifiers + **presentation** titles/prices |
| Not meaning | not an authoritative amount, not an order, not a payment |
| Initialization order | `app.js` imports cart → checkout → payment, sequentially, inside the demo-preview group |
| Error behavior | empty selection ⇒ existing toast, no modal; no automatic retry |

The checkout CTA in the prototype markup still calls `triggerDirectPaymentModal()`; B9 binds that name to `window.IkapiCart.requestCheckout()` so the existing inline handler keeps working while ownership moves to the handoff.

Payment layer publishes:

```js
window.IkapiCheckoutPayment = { open(reference), close(), selectMethod(code, name), previewEnabled };
```

The inline prototype handler names (`closeSnapOverlay`, `backToSnapSelector`, `selectPaymentMethod`, `setDemoPaymentStatus`, `checkPaymentStatus`, `toggleOrderDetailsDrawer`, `toggleVaAccordion`) remain global for markup compatibility.

## 5. Simulation boundary

| Behavior | Status |
|---|---|
| Fake order reference `IKP-20261116-XXX` | browser demo only; never persisted, never server-issued |
| Payment methods/status panels | presentation only; no gateway call |
| “Pembayaran Berhasil” panel | demo state only; **no** order paid, entitlement, earning or invoice |
| QA status switch | visible only under demo preview |
| Countdown | static prototype label; no persisted timer authority |
| Midtrans SDK / Snap / webhook / polling | not implemented |
| Demo preview off | modal does not open; honest “Pembayaran belum tersedia pada versi ini.”; QA panel hidden |

## 6. What Falih must implement

1. Server cart read/mutation in `Cart\CartPageController` + new cart controllers (C-07).
2. Render the items partial from `carts/cart_items` with server prices (display only).
3. Real selected-item state/handoff (subset of cart IDs), never a second cart store.
4. Remove the DOM-only mutation path once the server path is validated; retire the corresponding demo code.

## 7. What Ghazy must implement

1. `POST /keranjang/checkout` (C-09): revalidate cart, prices, availability, ownership; create order + snapshots server-side.
2. Payment initiation/status endpoints (C-10/C-11), idempotency, deadlines from server values.
3. Replace payment panels with server-driven states; keep layout classes.
4. Entitlement/earning effects only through the approved fulfillment transaction (with Devina/Dimas contracts).
5. Browser QA of the modal states after real integration.

## 8. Required later integration tests

- selected item belongs to the authenticated buyer's cart;
- browser-submitted price is ignored; server total wins;
- empty/invalid cart ⇒ 409 contract, no order;
- duplicate checkout attempt ⇒ idempotent response, no duplicate order;
- payment success only through verified gateway path;
- demo preview does not open a payment/order path in production configuration.

## 9. Conflict note

Shared presentation changes still need coordination. B9 removes the single-file bottleneck but does not promise zero merge conflicts.
