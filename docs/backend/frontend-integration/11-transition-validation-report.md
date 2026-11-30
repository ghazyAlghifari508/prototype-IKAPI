# B9 / 11 — Transition Validation Report

Runtime: PHP 8.4.27, Laravel 13.42.0, MySQL 8.4.3, Node 22, Vite 6. Test DB `ikapi_marketplace_test`; no destructive command on the development DB.

## 1. Route parity

| Check | Method | Result |
|---|---|---|
| Pre-B9 baseline | `php artisan route:list --json` captured to `tests/Feature/Transition/fixtures/route-baseline.json` (52 named product routes) | passed |
| Post-B9 comparison | method + URI + name + middleware tuple must match exactly; no additions | **52/52 identical**, 0 missing, 0 added |
| Duplicate names | scan `Route::getRoutes()` | none |
| Extracted handlers | `cart`, `books.index`, `publisher.dashboard`, `admin.dashboard`, `login.store` | resolve to domain controllers |
| Middleware parity | cart/reader/publisher/admin/logout/login.store/public | preserved |
| Dynamic binding | `{book:slug}`, optionally `{reply?}`, `{order?}`, `{event}`, `{community}` | preserved |

Test: `tests/Feature/Transition/RouteCompatibilityTest.php`.

## 2. Controller rendering

| Area | Result |
|---|---|
| Public home/catalog/detail/preview/agenda/community | 200 + expected view + data keys |
| Unknown book/agenda/community | 404 (no fallback row) |
| Guest protected buyer pages | redirect to `login` |
| Buyer cart/profile/settings/orders/library/reader/reviews/help/chatbot | 200 + expected views |
| Publisher dashboard/books/orders/finance/reviews/settings/invoice (optional id) | 200 + expected views/data |
| Admin dashboard/users/catalog/review-moderation/monitoring/payouts/communities/discussion-moderation | 200 + expected views |
| Role/approval guards | buyer → 403 on publisher/admin; pending publisher → redirect status |
| Proof pages | `/ui/foundation`, `/ui/shell/public` render |

Test: `tests/Feature/Transition/ControllerRenderingTest.php` (7 tests).

## 3. Session-aware layouts

| Check | Result |
|---|---|
| Guest header | Masuk/Daftar, no logout form, no authenticated identity |
| Buyer header | real name/email, POST logout form, demo-sync ids absent |
| Publisher sidebar | real publisher name + email, POST logout |
| Admin sidebar | real admin name + email, POST logout |
| Logout | POST `/keluar` ends session (`assertGuest`) |
| Client context | `{authenticated,role,name,initials,email,portal}`; no password/token/id keys |

Test: `tests/Feature/Transition/SessionAwareLayoutTest.php` (5 tests).

## 4. Demo isolation

| Check | Result |
|---|---|
| Default local/testing preview | enabled |
| Preview off | `demoPreview:false`, chatbot asset absent |
| Production hard-off | `DemoPreview::enabled()===false` even with config true; rendered flag false |
| Context fields | minimal, no sensitive authentication fields |

Test: `tests/Feature/Transition/DemoIsolationTest.php` (5 tests).

## 5. JavaScript separation (static + build)

| Check | Result |
|---|---|
| New modules exist; old `p6/checkout/cart.js` absent | passed |
| Every relative import in `app.js` resolves | passed |
| Handoff/event/API strings present in cart/checkout/payment | passed |
| HTTP utility has no domain rules | passed |
| `vite build` | passed; demo modules emitted as separate lazy chunks |

Test: `tests/Feature/Transition/JavaScriptSeparationTest.php` (4 tests).

## 6. Automated suites

| Suite | Command | Result |
|---|---|---|
| B9 transition | `php artisan test tests/Feature/Transition` | **31 passed, 250 assertions** |
| Full B4–B9 regression | `php artisan test` | **320 passed, 1826 assertions** |
| PHPStan level 7 | `vendor/bin/phpstan analyse --memory-limit=1G` | 0 errors |
| Pint (B9 paths) | `vendor/bin/pint --test app/Http/Controllers app/Support/Presentation app/Support/Frontend config/frontend-transition.php routes tests/Feature/Transition` | passed |
| Blade compile | `php artisan view:cache` | passed |

## 7. Visual preservation (source review)

| Classification | Changes |
|---|---|
| MECHANICAL | cart items/summary/payment overlay moved to partials (same markup/classes/ids); controller moves; route file moves |
| FUNCTIONAL | session-derived header account; real name/email; POST logout; CSRF meta; server error line in `x-ikapi.form-field` |
| SECURITY | demo modules gated; production hard-off; demo identity sync ids suppressed; payment simulation refuses when preview off |
| UNEXPECTED | none found in source diff; no CSS/typography/spacing/asset edits |
| DEFERRED VERIFICATION | browser QA and pixel comparison (explicitly out of B9) |

No redesign, no Tailwind palette change, no original prototype change.

## 8. Not executed / limitations

- Browser QA, Playwright, screenshots, visual regression — deferred.
- Midtrans sandbox, real payment, payout, full checkout E2E — out of scope.
- JS runtime behavior beyond build/import/static contract — needs later browser phase.
- Community, viewing history, reading preferences — blocked/deferred as in B8.
- Full feature business logic for every PIC — not started by design.

No claim of full visual parity or complete frontend integration is made.
