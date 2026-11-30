# PIC Assignment — Falih Afnan Fauzi

> Branch: `falih` · Assignment version: B11. Read root `AGENTS.md` first. Source code is the source of truth; this document scopes work, it does not implement it.

## 1. Official Scope

- **PIC:** Falih Afnan Fauzi
- **Branch:** `falih`
- **Assigned UC:** UC-07, UC-09, UC-10, UC-18, UC-19, UC-20
- **Domain:** Cart, reviews, reader, bookmarks
- **Out of scope:** Checkout/payment (Ghazy), publisher replies (Dimas), moderation (Lydia), invoice/library page (Devina), catalog queries (Vayola).

## 2. Use Case Requirements

| UC | Official description | Required backend behavior | Current status |
|---|---|---|---|
| UC-07 | Komentar & ulasan (smart filter) | Review CRUD with eligibility; smart content filter only if approved. | localStorage; filter missing. |
| UC-09 | Tambah ke keranjang | Persist add-to-cart with ownership/availability. | Not implemented. |
| UC-10 | Mengelola keranjang | List/remove/select persisted cart. | DOM simulation. |
| UC-18 | Membaca e-book | Entitlement-gated reader; protected asset delivery. | Reader public. |
| UC-19 | Bookmark | Persist bookmark per user/book/position. | localStorage. |
| UC-20 | Ulasan & evaluasi 4 skala | 4-dimension rating only if D-11 approved; otherwise document conflict. | 1 rating only. |

## 3. Feature Boundaries

**In scope:** Cart persistence/UI, reader authorization, progress/bookmarks, review create/history.

**Explicitly out of scope:** Checkout/payment (Ghazy), publisher replies (Dimas), moderation (Lydia), invoice/library page (Devina), catalog queries (Vayola).

## 4. Current Implementation Status

| Area | Actual current state | Missing business implementation |
|---|---|---|
| Cart | `Cart\CartPageController`, partials, `resources/js/ikapi/cart/cart.js` | Persisted CRUD/handoff server |
| Reader | `Reader\ReaderPageController`, `resources/views/buyer/reader/*`, `resources/js/ikapi/p6/reader/*` | Entitlement check + protected file |
| Reviews | `Reviews\ReviewHistoryPageController`, rating partial, `resources/js/ikapi/p6/reviews/*` | CRUD/eligibility/filter |
| Bookmarks/progress | Models/tables B5; JS localStorage | Backend operations |

B9 shared identity/layout/routes are available. Demo modules run only when `App\Support\Frontend\DemoPreview::enabled()` is true; production is hard-off. Do not treat fixtures/localStorage as authoritative after integration.

## 5. Shared Foundation Dependencies

- **Models/relationships:** `Cart`, `CartItem`, `Book`, `BookEntitlement`, `ReadingProgress`, `Bookmark`, `Review`, `ReviewReply`
- **Enums:** `BookStatus`, `EntitlementStatus`, `ReviewStatus`, `OrderStatus`
- **Authentication:** B6 session (`POST /masuk`, `POST /keluar`, `auth`, `active`).
- **Authorization:** `CartPolicy`, `BookPolicy` (`bookmark`,`review`), `BookEntitlementPolicy`, `BookmarkPolicy`, `ReadingProgressPolicy`, `ReviewPolicy`; gate `readBook`
- **Shared utilities:** `resources/js/ikapi/shared/http.js`, `form-errors.js`, `notifications.js`, `session-context.js`; `x-ikapi.form-field`; session-aware layouts.
- **Contracts:** B3 C-07/C-08/C-13/C-14/C-19; B9 cart boundary; B8 CART/LIB/REV.
- **Development scenarios:** CART-01..04/06; LIB-01..09; REV-01..05; paid COM.

Do not add migrations/models/enums/auth/authz/seeders for these.

## 6. Actual Source Code Entry Points

| Route / file | Actual implementation | Status |
|---|---|---|
| `GET /keranjang` | `Cart\CartPageController@index` | page only |
| Cart handoff | `resources/js/ikapi/cart/cart.js` → `ikapi:cart:checkout-requested` | demo |
| `GET /akun/perpustakaan/{book}/baca` | `Reader\ReaderPageController@show` | page only/no license check |
| `GET /akun/ulasan` | `Reviews\ReviewHistoryPageController@index` | fixture |
| Cart/review/reader routes | `routes/web/{cart,reader,reviews}.php` | existing GET only |

## 7. File Ownership

**Owned / primary:** `Cart\CartPageController`, `resources/views/partials/buyer/cart/items.blade.php`, `resources/js/ikapi/cart/*`, `Reader\*`, `routes/web/reader.php`, reader views/JS, `Reviews\*`, `routes/web/reviews.php`, review views/JS.

**Shared/coordinate:** `resources/views/buyer/checkout/cart.blade.php` composition, `resources/js/ikapi/checkout/*` (Ghazy), `resources/views/partials/buyer/books/rating.blade.php`, layouts, models/policies.

**Protected:** migrations, `app/Models`, `app/Enums`, middleware, policies, `routes/web.php` registration, layouts/header/sidebar, `app.js`/shared JS, setup scripts, lockfiles, test isolation. See `02-file-ownership-matrix.md` and `04-shared-foundation-change-policy.md`.

## 8. Cross-PIC Integration Contracts

| Dependency | Provider | Contract / source | Consumer responsibility |
|---|---|---|---|
| Checkout consumption | Ghazy | C-08/C-09 | Falih provides canonical cart query |
| Entitlement source | Devina | C-12/C-13 | Reader consumes active entitlement |
| Publisher reply | Dimas | C-20 | Falih displays reply |
| Moderation | Lydia | C-21 | Falih respects hidden/removed visibility |

Do not create a second authority for cart, order, payment, entitlement or financial records. If a contract is missing, document the blocker instead of inventing a parallel implementation.

## 9. Development Accounts and Scenarios

Buyer A/B carts; `buyer.empty@example.test`; entitlements B01/B02/B05/B06; progress/bookmarks; reviews. Payment synthetic; do not wait for Midtrans to build reader.

Accounts/passwords: `docs/backend/development-data/04-development-accounts.md` (password from local `.env`, never committed). Scenarios: `docs/backend/development-data/05-scenario-catalog.md`.

## 10. Implementation Roadmap

Execute **one phase at a time**; do not start the next phase without explicit instruction. Each phase must leave the repository coherent and tests runnable.

### FL1 — Cart persistence & operations

- **Objective:** Implement server cart add/remove/list with ownership.
- **Prerequisites:** B5/B6/B7; B8 carts.
- **Related UC:** UC-09/10
- **Files to inspect:** Cart models/migrations, cart page/partials, `cart.js`, CartPolicy.
- **Allowed changes:** Cart controllers/requests/routes, items partial/JS, tests.
- **Tasks:** Upsert item; qty rule; remove; ownership; availability; cart query; no checkout.
- **Integration dependencies:** Book availability Vayola/Dimas.
- **Required tests:** Add/remove/duplicate/ownership/unavailable; unique cart/user.
- **Acceptance:** Persisted cart correct; no cross-buyer; UI server data.
- **Deliverable:** Cart CRUD + tests.
- **Out of scope:** Checkout/payment.

### FL2 — Cart UI & checkout handoff

- **Objective:** Wire existing cart UI to server cart and selected-item handoff.
- **Prerequisites:** FL1; Ghazy C-08 contract.
- **Related UC:** UC-10/11 support
- **Files to inspect:** Cart resources/views/partials/JS, handoff event, C-08.
- **Allowed changes:** items partial, cart JS, handoff tests.
- **Tasks:** Render server items/prices; selection IDs; dispatch handoff; remove DOM authority; preserve markup.
- **Integration dependencies:** Ghazy consumer; no second cart store.
- **Required tests:** Selected IDs subset; price display only; empty state; handoff payload.
- **Acceptance:** Server cart authoritative; handoff presentation-only.
- **Deliverable:** Integrated cart UI + tests.
- **Out of scope:** Checkout creation.

### FL3 — Entitlement-gated reader

- **Objective:** Authorize reader via B7 and serve protected content.
- **Prerequisites:** FL? none; Devina entitlement data; storage design.
- **Related UC:** UC-18
- **Files to inspect:** `ReaderPageController`, `readBook` gate, `BookEntitlementPolicy`, reader views/JS, storage config.
- **Allowed changes:** Reader controller/route/views/tests, file delivery controller.
- **Tasks:** Check active entitlement; 403/404 policy; protected file route; no public paid file; progress read.
- **Integration dependencies:** Devina fulfillment; file assets.
- **Required tests:** Owner access; non-owner denied; revoked denied; no public URL.
- **Acceptance:** Only entitled buyer reads; no asset leak.
- **Deliverable:** Authorized reader + tests.
- **Out of scope:** Full reader redesign.

### FL4 — Reading progress & bookmarks

- **Objective:** Persist progress/bookmarks with ownership.
- **Prerequisites:** FL3; B5 tables.
- **Related UC:** UC-19
- **Files to inspect:** `ReadingProgress`, `Bookmark`, reader JS.
- **Allowed changes:** Reader controllers/requests/routes/tests, JS.
- **Tasks:** Save position/percent/timestamps; bookmark unique; remove; validate position.
- **Integration dependencies:** Entitlement.
- **Required tests:** Ownership/cross-user; validation; duplicate bookmark; completed state.
- **Acceptance:** Persisted per user/book; authorized.
- **Deliverable:** Progress/bookmarks + tests.
- **Out of scope:** Cross-device sync beyond DB.

### FL5 — Reviews & evaluation

- **Objective:** Implement eligible review create/update/history; resolve D-11.
- **Prerequisites:** Review eligibility (paid entitlement); order item source.
- **Related UC:** UC-07/20
- **Files to inspect:** `Review`, `ReviewPolicy`, `rating.blade.php`, review JS, order item.
- **Allowed changes:** Review controllers/requests/routes/views/JS/tests.
- **Tasks:** Require active entitlement/paid item; rating 1-5; unique user/book; smart filter only if approved; 4-scale only if D-11 approved else blocker.
- **Integration dependencies:** D-11; Lydia moderation visibility.
- **Required tests:** Eligibility, duplicate, rating bounds, ownership, hidden visibility.
- **Acceptance:** Only eligible buyers review; server data; moderation respected.
- **Deliverable:** Reviews + tests.
- **Out of scope:** Publisher reply/moderation.

### FL6 — Regression, security tests & handoff

- **Objective:** Consolidate cart/reader/review tests and handoff.
- **Prerequisites:** FL1–FL5.
- **Related UC:** all
- **Files to inspect:** Feature tests, B7 regressions.
- **Allowed changes:** Tests/handoff only.
- **Tasks:** Run domain + B7 tests; document demo removal and open blockers.
- **Integration dependencies:** None.
- **Required tests:** Relevant suites.
- **Acceptance:** Green; handoff.
- **Deliverable:** Handoff.
- **Out of scope:** Refactors.


## 11. Testing Requirements

- Cart ownership, duplicate, qty, availability.
- Handoff payload/selection.
- Reader entitlement/cross-user/protected asset.
- Progress/bookmark ownership.
- Review eligibility/rating/duplicate/visibility.

Use Pest/PHPUnit and the B4 test database guard. No SQLite substitution, no weakened assertions, no fabricated results. Report `PASSED/FAILED/NOT EXECUTED/BLOCKED`.

## 12. Acceptance Criteria

- Cart canonical/server; no duplicate store.
- Reader only entitled; no public paid file.
- Progress/bookmarks authorized.
- Reviews eligible and moderation-aware.
- UI preserved.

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
- Membuat checkout/payment atau entitlement grant sendiri.
- Menampilkan full e-book melalui public asset URL.
- Mengubah publisher reply/moderation.

## 14. Integration Handoff Requirements

Gunakan `07-feature-handoff-template.md`. Sertakan provider/consumer contract, test evidence, shared change requests, remaining blockers.

## 15. Unresolved Requirements

- D-11 4-dimension review.
- Smart content filter rule.
- Protected file storage/delivery implementation.
- D-17 revocation.

## Commands (B10)

```powershell
- Environment check: `powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\check-environment.ps1`
- Setup: `powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\setup-local.ps1`
- Seeding: `php artisan db:seed --class=DevelopmentSeeder` (after local `DEVELOPMENT_SEED_*` config)
- Run: `php artisan serve` + `npm run dev`
- Tests: `php artisan test` (disposable `ikapi_marketplace_test`)
```
