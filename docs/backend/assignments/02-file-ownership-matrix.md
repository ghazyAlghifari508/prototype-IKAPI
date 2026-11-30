# B11 / 02 — File Ownership Matrix

Based on actual B9 layout. “Allowed modifications” applies to normal feature work; shared/protected changes require `04-shared-foundation-change-policy.md`.

## 1. Foundation-owned (protected by default)

| Path / pattern | Responsibility | Primary owner | Consumers | Allowed modifications | Coordination |
|---|---|---|---|---|---|
| `database/migrations/*` | Shared schema | Foundation | All | none in feature work | coordinator approval + B12 |
| `app/Models/*` | Shared Eloquent contracts/relationships | Foundation | All | none without change request | foundation review |
| `app/Enums/*` | Shared status values | Foundation | All | none | foundation review |
| `app/Http/Middleware/*` | Account/role/approval guards | Foundation | All | none | foundation review |
| `app/Policies/*` | Shared authorization abilities | Foundation | All | none | foundation review |
| `app/Http/Controllers/Auth/LoginController.php` | B6 login/logout | Fadli (foundation) | All | only auth feature changes | Fadli + coordinator |
| `routes/web.php`, `routes/web/*.php` | Route registration/domain files | Foundation; domain routes added by PIC | All | add routes only in the domain file; no URL/name changes | owner of affected route |
| `resources/views/layouts/*`, `resources/views/partials/public/header.blade.php`, `resources/views/partials/portal/{sidebar,topbar,banner}.blade.php` | Shared shells/identity/logout | Foundation | All | no structural redesign; identity changes coordinated | foundation + affected PICs |
| `resources/js/app.js`, `resources/js/ikapi/shared.js`, `resources/js/ikapi/shell.js`, `resources/js/ikapi/modal.js`, `resources/js/ikapi/toast.js`, `resources/js/ikapi/shared/*` | Shared JS infrastructure | Foundation | All | append imports in phase block; no business logic in shared utils | foundation |
| `components/resources/js/ikapi/{head,session-context,form-field,toast,modal}.blade.php` | Shared UI primitives | Foundation | All | backward-compatible props only | foundation |
| `config/*`, `bootstrap/app.php`, `composer.json`, `package.json`, lockfiles | Runtime/config/dependencies | Foundation | All | none in feature work | coordinator approval |
| `scripts/*` | Setup/check utilities | Foundation (B10) | All | none | foundation |
| `phpunit.xml`, `tests/TestCase.php`, `tests/Pest.php` | Test isolation/safety | Foundation | All | none | foundation |
| `database/factories/*`, `database/seeders/*` | Shared factories/dev dataset | Foundation (B8) | All | use only; add test-local factories under `tests/` if needed | B8 owner |
| `docs/design/prototype-copy/` | Original HTML reference | Foundation | All | read-only | read-only |

## 2. PIC-owned domain files

| Path / pattern | Responsibility | Primary owner |
|---|---|---|
| `app/Http/Controllers/Catalog/*`, `routes/web/catalog.php`, `resources/views/buyer/{home,catalog,books}/*`, `resources/js/ikapi/buyer/{home,catalog,detail,preview}.js` | Catalog/search/detail/preview | Vayola |
| `app/Http/Controllers/Cart/*`, `routes/web/cart.php`, `resources/views/partials/buyer/cart/items.blade.php`, `resources/js/ikapi/cart/*` | Cart persistence/interactions | Falih |
| `resources/views/partials/buyer/cart/summary.blade.php`, `resources/views/partials/buyer/checkout/payment-modal.blade.php`, `resources/js/ikapi/checkout/*`, future `app/Http/Controllers/Checkout/*`, `routes/web/checkout-payment.php` | Checkout/payment | Ghazy |
| `app/Http/Controllers/Orders/*`, `routes/web/orders.php`, `resources/views/buyer/orders/*` | Purchase history/order display | Aprila (state consumed from Ghazy) |
| `app/Http/Controllers/Library/*`, `routes/web/library.php`, `resources/views/buyer/library/*` | Library page | Devina |
| `app/Http/Controllers/Reader/*`, `routes/web/reader.php`, `resources/views/buyer/reader/*`, `resources/js/ikapi/p6/reader/*` | Reader/progress/bookmarks | Falih |
| `app/Http/Controllers/Reviews/*`, `routes/web/reviews.php`, `resources/views/buyer/reviews/*`, `resources/views/partials/buyer/books/rating.blade.php`, `resources/js/ikapi/p6/reviews/*` | Buyer reviews | Falih |
| `app/Http/Controllers/Account/*`, `routes/web/account.php`, `resources/views/buyer/account/*`, `resources/js/ikapi/p6/account/*` | Buyer profile/settings/help | Fadli |
| `app/Http/Controllers/Auth/*PageController.php`, `routes/web/auth.php`, `resources/views/auth-demo/*`, `resources/js/ikapi/p6/auth/*` | Auth/registration/reset/status pages | Fadli |
| `app/Http/Controllers/Publisher/*`, `routes/web/publisher.php`, `resources/views/publisher/*`, `resources/js/ikapi/p8/*` | Publisher portal/books/orders/finance/reviews/settings | Dimas (invoice: Devina; orders listing: Aprila) |
| `app/Http/Controllers/Admin/*`, `routes/web/admin.php`, `resources/views/admin/*`, `resources/js/ikapi/p9/*` | Admin accounts/catalog/content/moderation/payouts | Devina (accounts/auth), Lydia (catalog/content/moderation/finance) |
| `app/Http/Controllers/Content/*`, `routes/web/content.php`, `resources/views/buyer/agenda/*`, `resources/js/ikapi/p6/agenda/*` | Public agenda | Lydia (management) / Aprila (display) |
| `app/Http/Controllers/Community/*`, `routes/web/community.php`, `resources/views/buyer/community/*`, `resources/js/ikapi/p7/*` | Community | **Unassigned** (no schema/owner) |

## 3. Shared page composition (multiple PICs)

| File | PICs | Boundary |
|---|---|---|
| `resources/views/buyer/checkout/cart.blade.php` | Falih, Ghazy | composition only; items partial Falih, summary/payment Ghazy |
| `resources/views/buyer/library/index.blade.php` | Devina, Aprila | Devina page/library data; Aprila search filtering within same data source |
| `resources/views/publisher/books.blade.php` | Dimas, Aprila | Dimas mutations; Aprila listing presentation |
| `resources/views/publisher/orders.blade.php` | Dimas, Aprila | Aprila listing; Dimas finance/sales consumers |
| `resources/views/publisher/finance.blade.php` | Dimas, Aprila | Dimas request; Aprila status/proof display |
| `resources/views/publisher/reviews.blade.php` | Dimas, Falih | Dimas replies; Falih review data |
| `resources/views/admin/review-moderation.blade.php` | Lydia, Falih | Lydia moderation; Falih review data |
| `resources/views/admin/login.blade.php` | Devina, Fadli | Devina admin UI; Fadli shared B6 endpoint |
| `resources/views/buyer/agenda/*` | Lydia, Aprila | Lydia content; Aprila display |
| `resources/views/buyer/orders/index.blade.php` | Aprila, Ghazy | Aprila presentation; Ghazy status source |
| `resources/views/admin/payouts.blade.php` | Lydia, Dimas | Lydia processing; Dimas withdrawal source |

## 4. Read-only references

`docs/backend/**`, `docs/design/prototype-copy/**`, `docs/spec/**`, `resources/data/ikapi/**` (until owning PIC replaces consumers), `public/assets/**`, `tests/Feature/{Auth,Authorization,Database,Models,Seeders}/*` (existing regression tests; do not weaken them).

## 5. Unassigned

| Path | Status |
|---|---|
| `app/Http/Controllers/Community/*`, `routes/web/community.php`, `resources/views/buyer/community/*`, `resources/js/ikapi/p7/*` | Unassigned; no schema (B2 D-29) |
| Chatbot/help widget (`resources/js/ikapi/buyer/chatbot-widget.js`, `resources/js/ikapi/p6/help/*`) | Prototype-only; no persistence contract |
| Additional admin monitoring content beyond UC-43 | No UC ownership; clarify first |

## 6. Test ownership

- Feature tests live under `tests/Feature/<Domain>/` (create domain folder when implementing). Existing `tests/Feature/{Auth,Authorization,Database,Models,Seeders,Transition}` are foundation regressions: keep green; do not weaken.
- PIC may create test-local fixtures/helpers under `tests/`; production factories remain B8-owned.
