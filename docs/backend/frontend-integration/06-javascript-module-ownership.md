# B9 / 06 — JavaScript Module Ownership

## 1. Entry points

| Entry | Loader | Content |
|---|---|---|
| `resources/js/app.js` | `@vite` in every shell head | shared infrastructure; demo group behind runtime flag |
| `resources/js/ikapi/buyer/chatbot-widget.js` | separate `@vite` only on pages with `@section('chatbot','1')` | floating demo chatbot; loaded only when `DemoPreview::enabled()` |

## 2. Always-loaded shared infrastructure

| Module | Responsibility |
|---|---|
| `ikapi/shared.js` | `onReady`, `formatRupiah` |
| `ikapi/shell.js` | portal drawer, notification panel, buyer account dropdown |
| `ikapi/modal.js` | existing modal open/close hooks |
| `ikapi/toast.js` | portal toast `<x-ikapi.toast>` |
| `ikapi/shared/session-context.js` | read identity/runtime context; `demoPreviewEnabled()` |
| `ikapi/shared/http.js` | same-origin JSON transport + `HttpError` |
| `ikapi/shared/form-errors.js` | field error rendering, submit state |
| `ikapi/shared/notifications.js` | bridge to existing toast renderers |

These modules contain no feature business logic and do not read localStorage.

## 3. Demo-gated group

Loaded only when `window.IKAPI_RUNTIME.demoPreview === true`:

`demo/state.js`, `demo/session.js`, `demo/notice.js`, `buyer/{toast,home,catalog,detail,preview}.js`, all `p6/*`, `p7/*`, `p8/*`, `p9/*`, plus the new `cart/cart.js`, `checkout/checkout.js`, `checkout/payment.js`.

Rationale: before B9 these modules were one always-on bundle of prototype simulation (localStorage identity, fake payment success, demo portals). Gating the whole group is the single fail-safe switch; production never starts them.

## 4. New domain modules (split from `p6/checkout/cart.js`)

| File | Owner | Responsibility |
|---|---|---|
| `ikapi/cart/cart.js` | Falih | cart line list, remove/favorite, totals/count presentation, checkout handoff |
| `ikapi/checkout/checkout.js` | Ghazy | consume handoff, checkout summary/order-details, demo reference, open payment layer |
| `ikapi/checkout/payment.js` | Ghazy | payment modal, method selector, VA accordion, order-details drawer, status panels, demo gate |

`p6/checkout/cart.js` was removed after verifying the only importer was `app.js`.

## 5. Initialization and duplicate listeners

- Every feature module still guards on its own page selector (`#cart-filled-view`, `#profile-form`, …).
- `shell.js` keeps its single `window.__ikapiShellBound` guard.
- Cart/checkout/payment bind one listener each (`keydown`, overlay click, handoff event); no module re-binds on navigation because Vite modules execute once per page load.
- The cart→checkout handoff is a single `CustomEvent`, not a global event bus; payload shape is documented in `07-cart-checkout-integration-boundary.md`.

## 6. Remaining shared-file risks

| File | Risk | Mitigation |
|---|---|---|
| `resources/js/app.js` | every new page module adds an import | imports grouped by phase; one import line per module |
| `ikapi/shared/*` | becoming a business-logic dumping ground | documented “transport/presentation only” rule |
| `partials/public/header.blade.php` | shared by all buyer pages | layout owns identity props; pages only opt into `account`/`identity_ids` sections |
| `partials/portal/sidebar.blade.php` | publisher + admin share markup | persona list from `Navigation`; identity/logout from one partial |
| `resources/js/ikapi/shared.js` | generic helpers | only helpers used by ≥2 modules |

No JavaScript framework was added; Alpine remains installed but unused as before.
