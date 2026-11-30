# PIC Assignment — Aprila Cahya Nabila

> Branch: `april` · Assignment version: B11. Read root `AGENTS.md` first. Source code is the source of truth; this document scopes work, it does not implement it.

## 1. Official Scope

- **PIC:** Aprila Cahya Nabila
- **Branch:** `april`
- **Assigned UC:** UC-17, UC-24, UC-25, UC-33, UC-34, UC-37
- **Domain:** Purchase history, library search, public content, publisher listings/orders, withdrawal status
- **Out of scope:** Order/payment creation (Ghazy), library entitlement creation (Devina), book CRUD (Dimas), content CRUD (Lydia), withdrawal processing (Lydia).

## 2. Use Case Requirements

| UC | Official description | Required backend behavior | Current status |
|---|---|---|---|
| UC-17 | Riwayat pembelian | Own orders/items/payments with filters/pagination. | Fixture. |
| UC-24 | Cari buku di perpustakaan | Search within own entitlements. | DOM. |
| UC-25 | Agenda & berita literasi | Published content display/detail. | Fixture; dual PIC. |
| UC-33 | Daftar produk penerbit | Owned books listing/search/status. | Fixture. |
| UC-34 | Pesanan masuk penerbit | Publisher-attributed items only. | Fixture. |
| UC-37 | Status/bukti pencairan | Canonical withdrawal status/proof. | Partial. |

## 3. Feature Boundaries

**In scope:** Buyer purchase history, library search, public agenda/news display, publisher product/order listings, withdrawal status display.

**Explicitly out of scope:** Order/payment creation (Ghazy), library entitlement creation (Devina), book CRUD (Dimas), content CRUD (Lydia), withdrawal processing (Lydia).

## 4. Current Implementation Status

| Area | Actual current state | Missing business implementation |
|---|---|---|
| Orders | `Orders\OrderHistoryPageController`, `resources/views/buyer/orders/*`, `resources/js/ikapi/p6/orders/*` | DB query/filter |
| Library | `Library\LibraryPageController` shared; search UI | Search within entitlements |
| Agenda/news | `Content\AgendaController`, views, `resources/js/ikapi/p6/agenda/*` | DB queries |
| Publisher listings | `Publisher\{BookPage,OrderPage,FinancePage}Controller`, `resources/js/ikapi/p8/*` | Attributed queries/status |

B9 shared identity/layout/routes are available. Demo modules run only when `App\Support\Frontend\DemoPreview::enabled()` is true; production is hard-off. Do not treat fixtures/localStorage as authoritative after integration.

## 5. Shared Foundation Dependencies

- **Models/relationships:** `Order`, `OrderItem`, `Payment`, `BookEntitlement`, `Book`, `PublisherProfile`, `Event`, `NewsArticle`, `Withdrawal`, `PublisherEarning`
- **Enums:** `OrderStatus`, `PaymentStatus`, `EntitlementStatus`, `BookStatus`, `ContentStatus`, `WithdrawalStatus`
- **Authentication:** B6 session (`POST /masuk`, `POST /keluar`, `auth`, `active`).
- **Authorization:** `OrderPolicy`, `OrderItemPolicy`, `BookEntitlementPolicy`, `BookPolicy`, `EventPolicy`, `NewsArticlePolicy`, `WithdrawalPolicy`, `PublisherEarningPolicy`
- **Shared utilities:** `resources/js/ikapi/shared/http.js`, `form-errors.js`, `notifications.js`, `session-context.js`; `x-ikapi.form-field`; session-aware layouts.
- **Contracts:** B3 C-15/C-16/C-22; B8 paid COM/LIB/AGD/NEWS/WDR; B9 entry points.
- **Development scenarios:** Paid COM, LIB-01/02, AGD-01..05, NEWS-01..04, PUB-04 no sales, WDR.

Do not add migrations/models/enums/auth/authz/seeders for these.

## 6. Actual Source Code Entry Points

| Route / file | Actual implementation | Status |
|---|---|---|
| `GET /akun/pesanan` | `Orders\OrderHistoryPageController@index` | fixture |
| `GET /akun/perpustakaan` | `Library\LibraryPageController@index` | shared Devina/fixture |
| `GET /agenda`, `/agenda/{event}` | `Content\AgendaController` | fixture |
| `GET /penerbit/buku` | `Publisher\BookPageController@index` | shared Dimas/fixture |
| `GET /penerbit/pesanan` | `Publisher\OrderPageController@index` | fixture |
| `GET /penerbit/keuangan` | `Publisher\FinancePageController@index` | shared Dimas/simulation |

## 7. File Ownership

**Owned / primary:** `Orders\*`, `routes/web/orders.php`, `resources/views/buyer/orders/*`, `resources/js/ikapi/p6/orders/*`, library search UI within Devina page, `Content\AgendaController` public display, agenda views/JS, publisher listing views/JS portions owned with Dimas.

**Shared/coordinate:** `Library\LibraryPageController` (Devina), `Publisher\*` pages (Dimas), `Content\AgendaController` (Lydia manage), layouts, models/policies.

**Protected:** migrations, `app/Models`, `app/Enums`, middleware, policies, `routes/web.php` registration, layouts/header/sidebar, `app.js`/shared JS, setup scripts, lockfiles, test isolation. See `02-file-ownership-matrix.md` and `04-shared-foundation-change-policy.md`.

## 8. Cross-PIC Integration Contracts

| Dependency | Provider | Contract / source | Consumer responsibility |
|---|---|---|---|
| Orders/payments | Ghazy | C-09/C-15 | Read-only canonical |
| Entitlements | Devina | C-13 | Same library dataset |
| Content | Lydia | C-22 | Read published only |
| Publisher books/finance | Dimas | C-05/C-17/C-18 | Read-only attributed/status |

Do not create a second authority for cart, order, payment, entitlement or financial records. If a contract is missing, document the blocker instead of inventing a parallel implementation.

## 9. Development Accounts and Scenarios

Buyer A/B histories; empty buyer; published/draft/archived content; publisher D empty sales; withdrawals states; proof synthetic.

Accounts/passwords: `docs/backend/development-data/04-development-accounts.md` (password from local `.env`, never committed). Scenarios: `docs/backend/development-data/05-scenario-catalog.md`.

## 10. Implementation Roadmap

Execute **one phase at a time**; do not start the next phase without explicit instruction. Each phase must leave the repository coherent and tests runnable.

### AP1 — Buyer purchase history

- **Objective:** Own orders with status/total/filter/pagination.
- **Prerequisites:** Paid/fixture orders; OrderPolicy.
- **Related UC:** UC-17
- **Files to inspect:** Orders controller/views/JS, models/policies.
- **Allowed changes:** Orders controller/query/request/view/JS/tests.
- **Tasks:** Query own only; items/snapshots; status; filters/pagination; empty; ownership.
- **Integration dependencies:** Ghazy status source.
- **Required tests:** Ownership, totals, status, pagination, empty, no cross-buyer.
- **Acceptance:** Canonical own history.
- **Deliverable:** History + tests.
- **Out of scope:** Order creation.

### AP2 — Library search

- **Objective:** Search own entitlements within shared library dataset.
- **Prerequisites:** Devina library query; entitlement policy.
- **Related UC:** UC-24
- **Files to inspect:** Library controller/view/JS, entitlement model.
- **Allowed changes:** Library search controller/query/view/JS tests (coordinate Devina).
- **Tasks:** Owner-scoped query before search/pagination; book fields; empty; preserve UI.
- **Integration dependencies:** Devina page composition.
- **Required tests:** Search scope, cross-buyer, pagination, empty, no non-entitled results.
- **Acceptance:** Authorized dataset only.
- **Deliverable:** Library search + tests.
- **Out of scope:** Entitlement creation.

### AP3 — Public agenda/news

- **Objective:** Render published content/detail with valid dates.
- **Prerequisites:** Lydia content; Event/News models.
- **Related UC:** UC-25
- **Files to inspect:** Agenda controller/views/JS, content models.
- **Allowed changes:** Public content controllers/views/tests.
- **Tasks:** Published only; order by start/published; detail 404; empty; date formatting.
- **Integration dependencies:** Lydia CRUD.
- **Required tests:** Visibility, ordering, 404, empty, draft hidden.
- **Acceptance:** Canonical public content.
- **Deliverable:** Public content + tests.
- **Out of scope:** Content CRUD.

### AP4 — Publisher product listing

- **Objective:** List owned products with status/search.
- **Prerequisites:** Dimas book data; B7 publisher ownership.
- **Related UC:** UC-33
- **Files to inspect:** Publisher book page/view/JS, BookPolicy.
- **Allowed changes:** Publisher listing query/view/tests (coordinate Dimas).
- **Tasks:** Filter by publisher_profile_id; published/draft status; search; no cross-publisher.
- **Integration dependencies:** Dimas mutations.
- **Required tests:** Ownership, status, search, pagination, empty.
- **Acceptance:** Owned products only.
- **Deliverable:** Listing + tests.
- **Out of scope:** Book CRUD.

### AP5 — Incoming publisher orders

- **Objective:** List publisher-attributed items without cross-publisher data.
- **Prerequisites:** Paid/valid orders; OrderItem attribution.
- **Related UC:** UC-34
- **Files to inspect:** OrderItem/publisher page/view/JS, OrderPolicy viewForPublisher.
- **Allowed changes:** Publisher order query/controller/view/tests.
- **Tasks:** Filter by publisher item; aggregate per order; buyer metadata minimal; no other items/finance/gateway payload.
- **Integration dependencies:** Ghazy orders.
- **Required tests:** Attribution, multi-publisher, isolation, empty.
- **Acceptance:** Only own items.
- **Deliverable:** Incoming orders + tests.
- **Out of scope:** Order status mutation.

### AP6 — Withdrawal status

- **Objective:** Display canonical withdrawal status/history/proof per policy.
- **Prerequisites:** Dimas withdrawals; Lydia processing; D-14.
- **Related UC:** UC-37
- **Files to inspect:** Withdrawal/History, finance view/JS, policy.
- **Allowed changes:** Publisher finance status view/query/tests.
- **Tasks:** Own only; persisted status/timestamps/reason; proof authorized; no mutation.
- **Integration dependencies:** D-14 proof actor.
- **Required tests:** Ownership, status, proof access, empty, no cross-publisher.
- **Acceptance:** Read-only canonical status.
- **Deliverable:** Status view + tests.
- **Out of scope:** Withdrawal processing.

### AP7 — Query isolation tests & handoff

- **Objective:** Consolidate listing/search cross-domain tests and handoff.
- **Prerequisites:** AP1–AP6.
- **Related UC:** all
- **Files to inspect:** tests/policies.
- **Allowed changes:** Tests/handoff.
- **Tasks:** Run domain + B7 tests; document content/library shared boundaries.
- **Integration dependencies:** Devina/Dimas/Lydia/Ghazy.
- **Required tests:** Relevant suites.
- **Acceptance:** Green; handoff.
- **Deliverable:** Handoff.
- **Out of scope:** Other PIC features.


## 11. Testing Requirements

- Order ownership/filters/totals.
- Library search entitlement scope.
- Content publication/order/404.
- Publisher product/order attribution isolation.
- Withdrawal status ownership/proof.

Use Pest/PHPUnit and the B4 test database guard. No SQLite substitution, no weakened assertions, no fabricated results. Report `PASSED/FAILED/NOT EXECUTED/BLOCKED`.

## 12. Acceptance Criteria

- No cross-user/cross-publisher leaks.
- Canonical data only.
- Published content only.
- No mutation of others' domains.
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
- Membuat query order/payment/entitlement kedua yang mengabaikan policy.
- Membuat content CRUD.
- Menampilkan item/financial publisher lain.

## 14. Integration Handoff Requirements

Gunakan `07-feature-handoff-template.md`. Sertakan provider/consumer contract, test evidence, shared change requests, remaining blockers.

## 15. Unresolved Requirements

- UC-25 dual-owner technical boundary.
- D-14 proof actor.
- Incoming-order fields/privacy policy.
- Pagination/search requirements detail.

## Commands (B10)

```powershell
- Environment check: `powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\check-environment.ps1`
- Setup: `powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\setup-local.ps1`
- Seeding: `php artisan db:seed --class=DevelopmentSeeder` (after local `DEVELOPMENT_SEED_*` config)
- Run: `php artisan serve` + `npm run dev`
- Tests: `php artisan test` (disposable `ikapi_marketplace_test`)
```
