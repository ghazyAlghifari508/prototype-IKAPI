# B9 HANDOFF — Frontend-to-Backend Transition Foundation → B10

## A. Phase summary

B9 menyiapkan shared integration infrastructure di atas B4–B8 tanpa mengubah desain atau mengimplementasikan business logic PIC:

- route separation per domain dengan URL/nama/middleware identik;
- controller separation per domain; 4 controller multi-domain dihapus setelah verifikasi referensi;
- shared layout session-aware (identitas B6 asli, logout POST, guest/member);
- minimal client identity context + CSRF meta;
- shared JS HTTP/form-error/notification/session-context;
- cart/checkout/payment dipisah (JS + partial) dengan handoff eksplisit;
- demo preview server-controlled, hard-off di production;
- 31 transition tests + full B4–B9 regression 320 tests lulus; Vite build, PHPStan, Pint lulus.

Tidak ada schema/enum/authz contract yang diubah. Tidak ada feature CRUD, Midtrans, atau fulfillment.

## B. Repository state

| Item | Kondisi |
|---|---|
| Branch | `feature/backend-foundation` |
| Starting commit | `bc5db0ee1ed0acf42eb28ce5a3525e145d65b94a` |
| Route changes | `routes/web.php` = central include; 13 file `routes/web/*`; 52 product route tuple identik |
| Controller changes | 8 domain folder/namespace baru; 4 controller dihapus; community dipindah namespace |
| Blade changes | header/layouts session-aware; cart page jadi composition + 3 partial; form-field error visibility; CSRF meta |
| JS changes | `app.js` shared + gated demo group; cart/checkout/payment split; 4 shared module baru |
| Legacy retired | `BuyerPagesController`, `PublisherController`, `AdminController`, `AuthDemoController`, `p6/checkout/cart.js` |
| Tests added | `tests/Feature/Transition` (31 tests) + baseline fixture |
| Docs added | `docs/backend/frontend-integration/*` (11 + handoff ini) |
| Commit/push | tidak dilakukan |

## C. Current frontend architecture

- Layouts: `public`, `portal` (publisher/admin), `auth`, `plain`; shared header/sidebar partials.
- Routes: domain files (catalog, auth, account, cart, orders, library, reader, reviews, content, community, publisher, admin, proof).
- Controllers: `App\Http\Controllers\{Catalog,Auth,Account,Cart,Orders,Library,Reader,Reviews,Content,Community,Publisher,Admin}`.
- JS: `app.js` entry; shared infrastructure always; demo modules dynamic/gated; page-specific modules under `ikapi/{buyer,p6,p7,p8,p9,cart,checkout}`.
- Vite inputs: `resources/css/app.css`, `resources/js/app.js`, `resources/js/ikapi/buyer/chatbot-widget.js` (chatbot only emitted under preview).
- Data: fixtures + localStorage demo still drive non-migrated features; server auth/session drives identity.

## D. Shared infrastructure reference

| Item | Actual |
|---|---|
| Identity | `App\Support\Presentation\ViewerIdentity::current()` |
| Preview flag | `App\Support\Frontend\DemoPreview::enabled()` / `config/frontend-transition.php` |
| Auth middleware | `auth`, `active`; role `role:*`; `publisher.approved` (B7) |
| Policies | unchanged B7 policies |
| Identity context | `components/ikapi/session-context.blade.php` → `#ikapi-identity-context` + `window.IKAPI_RUNTIME` |
| CSRF | `@csrf` forms; `<meta name="csrf-token">` for fetch |
| Form component | `x-ikapi.form-field` (`:error="$errors->first('field')"`) |
| HTTP | `ikapi/shared/http.js` (`requestJson`, `HttpError`, no mutation retry) |
| Form errors/loading | `ikapi/shared/form-errors.js` (`applyFormErrors`, `setSubmitting`) |
| Notifications | `ikapi/shared/notifications.js` (existing toast renderers) |
| Route URLs to JS | page-specific `data-*` attributes rendered with `route()` |

## E. Cart and checkout boundary

- Cart: `Cart\CartPageController`, `partials/buyer/cart/items.blade.php`, `ikapi/cart/cart.js` (Falih).
- Checkout: `partials/buyer/cart/summary.blade.php`, `ikapi/checkout/checkout.js` (Ghazy).
- Payment: `partials/buyer/checkout/payment-modal.blade.php`, `ikapi/checkout/payment.js` (Ghazy).
- Page composition: `resources/views/buyer/checkout/cart.blade.php` only.
- Handoff: `ikapi:cart:checkout-requested` with `{items:[{id,title,price}]}`; presentation only.
- Simulation: fake order reference/status; no persistence, entitlement, earning, gateway call; disabled when preview off.

Falih/Ghazy can work in parallel on their own modules/partials; the shared page composition changes need coordination.

## F. Demo retirement status

| Item | Status |
|---|---|
| Retired | `p6/checkout/cart.js` (split), legacy multi-domain controllers |
| Remaining demo | auth demo JS, p6/p7/p8/p9 modules, buyer catalog/detail/preview/home, demo state/session/notice, chatbot widget |
| Remaining fixture consumers | most buyer/publisher/admin/content pages until PIC integration |
| Preview config | server flag; local/testing on, production hard-off |
| Normal runtime restriction | demo group + chatbot not loaded; payment simulation refuses |
| Not migrated | catalog queries, cart, checkout/payment, orders/invoice, library/reader, reviews, publisher finance, admin operations, community |
| Remove demo per feature | only after PIC implementation + consumer search + regression (see doc 08) |

## G. Instructions for B10

Actual local requirements:

| Component | Version/command |
|---|---|
| PHP | 8.4.27 (`php` CLI) |
| Composer | `composer install` |
| Node | 22 (`node`, `npm`) |
| Package manager | npm (`package-lock.json`/`package.json`); no new JS dependency added by B9 |
| MySQL | 8.4.3, local `127.0.0.1:3306` |
| DB config | `.env`: `DB_CONNECTION=mysql`, `DB_DATABASE=ikapi_marketplace`, `DB_USERNAME`, `DB_PASSWORD` |
| Migrations | `php artisan migrate` |
| Dev data | B8: set `DEVELOPMENT_SEED_PASSWORD`, `DEVELOPMENT_SEED_ALLOWED_DATABASES=ikapi_marketplace`, then `php artisan db:seed --class=DevelopmentSeeder` |
| Dev preview | default on for local; `FRONTEND_DEMO_PREVIEW=false` to disable |
| Laravel serve | `php artisan serve` |
| Vite dev | `npm run dev` |
| Build | `npm run build` |
| Tests | `php artisan test`; B9 subset `php artisan test tests/Feature/Transition` |
| Static | `vendor/bin/phpstan analyse --memory-limit=1G`, Pint on relevant paths |

Windows notes: PHP/Node may not be on PATH; use their absolute paths or add them. MySQL service must run. No Docker, no Breeze, no new framework. Known blockers: none for setup; missing PIC business implementations are expected.

## H. Instructions for B11

Use `03-controller-ownership-reference.md`, `06-javascript-module-ownership.md`, `09-pic-integration-entry-points.md`, `10-shared-file-conflict-mitigation.md` to write PIC instructions. Enforce: add routes only in the domain file; do not fork shared layouts/components; use B7 middleware/policies; use B8 seed scenarios; never treat demo/localStorage as authority.

## I. Instructions for B12

Available: route parity fixture/test, controller rendering tests, layout identity tests, demo isolation tests, full B4–B9 regression, Vite build, PHPStan, Pint, Blade compile. Outstanding: browser QA/pixel parity, real Midtrans/payment, real checkout, feature-level tests per PIC, protected file delivery, demo isolation browser behavior.

## J. Feature readiness matrix

| PIC | Infrastructure | Data | Feature implementation | Integration state | Behavior dependency |
|---|---|---|---|---|---|
| Fadli | ready (auth/account entry points) | B8 accounts | not started | identity shared; profile demo | register/reset/profile update |
| Ghazy | ready (cart/checkout entry points) | B8 commerce | not started | simulation isolated | checkout/payment/fulfillment |
| Falih | ready (cart/reader/reviews) | B8 library/cart | not started | simulation isolated | cart/reader/review mutations |
| Dimas | ready (publisher pages) | B8 publisher/finance | not started | fixture | book/finance/withdrawal logic |
| Devina | ready (invoice/library/admin login) | B8 paid orders | not started | fixture | invoice/library/approval |
| Lydia | ready (moderation/payouts/content) | B8 moderation/finance/content | not started | fixture/demo | moderation/withdrawal/content CRUD; community blocked |
| Vayola | ready (catalog entry) | B8 catalog | not started | fixture | DB catalog/search/filter |
| Aprila | ready (orders/library/content) | B8 orders/library | not started | fixture | real queries/projection |

## K. Open issues

- Community schema/owner missing (B2 D-29).
- Viewing history deferred, reading preferences provisional.
- Cart count/notification panel still demo/static.
- Admin account block link has no profile route.
- Payment/checkout/invoice remain simulation/fixture.
- No browser QA yet; visual parity not claimed beyond source review.
- Midtrans/payout not implemented (by design).
- Fee/withdrawal/availability business decisions (D-12/D-13/D-18) remain for PICs.

## L. Readiness status

**`READY FOR B10 WITH NON-BLOCKING OPEN QUESTIONS`**

B10 can document/install the local toolchain, migrations, B8 seeding and B9 test/build commands. Remaining questions are feature integrations owned by PICs, not setup blockers. B10 was not started.
