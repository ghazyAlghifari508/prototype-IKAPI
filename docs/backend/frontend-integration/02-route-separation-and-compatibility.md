# B9 / 02 — Route Separation and Compatibility

## 1. Registration mechanism

`routes/web.php` is now a central include entry; each domain file registers its own routes once (B3 §1):

| File | Domain | Owner |
|---|---|---|
| `routes/web/catalog.php` | home, catalog, book detail/preview | Vayola |
| `routes/web/auth.php` | login/register/reset/verification/onboarding/publisher status + B6 submit/logout | Fadli |
| `routes/web/account.php` | buyer profile, settings, help, chatbot | Fadli |
| `routes/web/cart.php` | cart page | Falih |
| `routes/web/orders.php` | purchase history | Ghazy (state) / Aprila (view) |
| `routes/web/library.php` | personal library | Devina |
| `routes/web/reader.php` | web reader | Falih |
| `routes/web/reviews.php` | review history | Falih |
| `routes/web/content.php` | public agenda | Lydia / Aprila |
| `routes/web/community.php` | community pages | unassigned |
| `routes/web/publisher.php` | publisher portal + auth aliases | Dimas (invoice: Devina) |
| `routes/web/admin.php` | administrator portal + login page | Devina / Lydia |
| `routes/web/proof.php` | `/ui/foundation`, `/ui/shell/*` | foundation, not product |

Include order in `routes/web.php` mirrors the previous file order, so route matching precedence is unchanged.

## 2. Compatibility result

- Baseline captured before changes with `php artisan route:list --json`: **55 routes** total, **52 named product routes** (storage/health excluded).
- After separation: **55 routes**, **52 named product routes**; every baseline method + URI + name + middleware tuple is still present, with no additions.
- Fixture: `tests/Feature/Transition/fixtures/route-baseline.json`.
- Automated parity test: `tests/Feature/Transition/RouteCompatibilityTest.php`.

| Area | Previous | After B9 | Result |
|---|---|---|---|
| Public URLs | `/`, `/katalog`, `/buku/{book:slug}`, `/buku/{book:slug}/cuplikan` | identical | passed |
| Auth URLs | `/masuk`, `/daftar`, `/lupa-kata-sandi`, `/verifikasi-email`, `/onboarding`, `/status-pendaftaran-penerbit`, `POST /masuk`, `POST /keluar` | identical | passed |
| Buyer URLs | `/akun/*`, `/keranjang`, `/agenda*`, `/komunitas*` | identical | passed |
| Publisher URLs | `/penerbit/*` | identical | passed |
| Admin URLs | `/admin/*` | identical | passed |
| Route names | 50 product names from B3 | identical | passed |
| Middleware | `web`, `auth`, `active`, `role:*`, `publisher.approved`, `guest`, `throttle:login` | identical | passed |
| Route parameter binding | `{book:slug}` on catalog, `{event}`, `{community}`, `{topic}`, `{reply?}`, `{order?}` | identical | passed |

No URL or route name was renamed. Only the handler location (closure → domain controller) and the definition file changed.

## 3. Middleware preservation

Protected domains stayed protected:

- buyer account/cart/orders/library/reader/reviews: `auth` + `active` (except help/chatbot which keep `auth`).
- publisher core: `auth` + `role:publisher` + `publisher.approved`.
- admin: `auth` + `role:admin`.
- publisher/admin login aliases: `guest`.
- B6 `POST /masuk`: `guest` + `throttle:login`; `POST /keluar`: `auth`.

`RouteCompatibilityTest` asserts these examples; the fixture comparison asserts all 52 routes.

## 4. Intentional differences

| Difference | Reason | Security/visual impact |
|---|---|---|
| Handler class moved to `App\Http\Controllers\<Domain>\*` | reduce shared-file conflicts (B3 §3) | none; same action/behavior |
| Header logout is a POST form to `logout` when authenticated | B6 logout is POST + CSRF; legacy link only cleared browser storage | security improvement; same visual classes |
| Demo-sync DOM ids suppressed when the real user is authenticated | prevent localStorage demo profile overwriting real identity | no visual change; identity stays server-rendered |
| `@section('account','guest')` removed from product pages | allow session-aware header on public/auth pages | logged-in users now see their member menu where they previously saw guest |
| Demo chatbot asset loaded only under preview | prevent production demo widget | no change locally |

## 5. No speculative endpoints

B9 adds **no** POST/PUT/PATCH/DELETE business endpoint. Proposed contracts (checkout, payment, profile, publisher CRUD, moderation) remain documentation for their PIC; adding them now would be fake functionality.

## 6. Proof routes

`/ui/foundation` and `/ui/shell/*` are not product pages. They remain closure routes in `routes/web/proof.php`, unchanged and not linked from navigation.
