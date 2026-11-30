# PIC Assignment — Vayola Aura Mecca

> Branch: `vayola` · Assignment version: B11. Read root `AGENTS.md` first. Source code is the source of truth; this document scopes work, it does not implement it.

## 1. Official Scope

- **PIC:** Vayola Aura Mecca
- **Branch:** `vayola`
- **Assigned UC:** UC-04, UC-05, UC-06, UC-08, UC-21, UC-27
- **Domain:** Catalog, search, detail, preview, category filters, viewing history
- **Out of scope:** Book CRUD (Dimas), review CRUD (Falih), cart (Falih), admin moderation (Lydia), content (Lydia/Aprila).

## 2. Use Case Requirements

| UC | Official description | Required backend behavior | Current status |
|---|---|---|---|
| UC-04 | Lihat katalog | Published books listing/pagination. | Fixture. |
| UC-05 | Cari buku | Validated server search title/author. | Client-side. |
| UC-06 | Detail buku | Book+publisher+categories+reviews/rating. | Fixture. |
| UC-08 | Preview buku | Public preview sample, not full paid file. | Fixture one book. |
| UC-21 | Filter kategori | Server filter/facets. | Client-side. |
| UC-27 | Riwayat buku dilihat | Deferred: no table/contract. | Not implemented. |

## 3. Feature Boundaries

**In scope:** Public catalog listing/search/filter/detail/preview; viewing history only if schema approved.

**Explicitly out of scope:** Book CRUD (Dimas), review CRUD (Falih), cart (Falih), admin moderation (Lydia), content (Lydia/Aprila).

## 4. Current Implementation Status

| Area | Actual current state | Missing business implementation |
|---|---|---|
| Catalog | `Catalog\HomeController/CatalogController/BookController`, `routes/web/catalog.php`, `resources/views/buyer/{home,catalog,books}/*`, `resources/js/ikapi/buyer/*` | DB queries/search/pagination |
| Preview | `books.preview` view/fixture | Per-book preview asset |
| Viewing history | none; D-30 deferred | No table |

B9 shared identity/layout/routes are available. Demo modules run only when `App\Support\Frontend\DemoPreview::enabled()` is true; production is hard-off. Do not treat fixtures/localStorage as authoritative after integration.

## 5. Shared Foundation Dependencies

- **Models/relationships:** `Book`, `Category`, `PublisherProfile`, `Review` (read aggregates)
- **Enums:** `BookStatus`, `ReviewStatus`
- **Authentication:** B6 session (`POST /masuk`, `POST /keluar`, `auth`, `active`).
- **Authorization:** `BookPolicy` (`view`), `CategoryPolicy`
- **Shared utilities:** `resources/js/ikapi/shared/http.js`, `form-errors.js`, `notifications.js`, `session-context.js`; `x-ikapi.form-field`; session-aware layouts.
- **Contracts:** B3 C-04; B2 D-05/D-30; B8 BOOK/CAT; B9 catalog entry points.
- **Development scenarios:** BOOK-01..16 (12 published, drafts, taken_down, archived), CAT-01..04.

Do not add migrations/models/enums/auth/authz/seeders for these.

## 6. Actual Source Code Entry Points

| Route / file | Actual implementation | Status |
|---|---|---|
| `GET /` | `Catalog\HomeController@index` | fixture |
| `GET /katalog` | `Catalog\CatalogController@index` | fixture |
| `GET /buku/{book:slug}` | `Catalog\BookController@show` | fixture |
| `GET /buku/{book:slug}/cuplikan` | `Catalog\BookController@preview` | fixture |
| Preview/reader assets | `preview.json`, reader assets | not DB-backed |

## 7. File Ownership

**Owned / primary:** `Catalog\*` controllers, `routes/web/catalog.php`, `resources/views/buyer/{home,catalog,books}/*`, `resources/js/ikapi/buyer/{home,catalog,detail,preview}.js`, catalog tests.

**Shared/coordinate:** `app/Models/Book*`/`Category`, `resources/views/partials/buyer/{hero,shelf,categories,books/*}`, layouts/header, review partial (Falih), routes registration.

**Protected:** migrations, `app/Models`, `app/Enums`, middleware, policies, `routes/web.php` registration, layouts/header/sidebar, `app.js`/shared JS, setup scripts, lockfiles, test isolation. See `02-file-ownership-matrix.md` and `04-shared-foundation-change-policy.md`.

## 8. Cross-PIC Integration Contracts

| Dependency | Provider | Contract / source | Consumer responsibility |
|---|---|---|---|
| Book/publication data | Dimas | C-05 | Vayola reads only published/visible |
| Reviews/rating | Falih | C-19 | Read-only aggregates |
| Moderation status | Lydia | BookStatus | Filter non-public |
| Content | Lydia/Aprila | C-22 | Agenda/news separate |

Do not create a second authority for cart, order, payment, entitlement or financial records. If a contract is missing, document the blocker instead of inventing a parallel implementation.

## 9. Development Accounts and Scenarios

Use seeded books/prices/categories; 12 published fit page size; empty search via unmatched term; no viewing history data.

Accounts/passwords: `docs/backend/development-data/04-development-accounts.md` (password from local `.env`, never committed). Scenarios: `docs/backend/development-data/05-scenario-catalog.md`.

## 10. Implementation Roadmap

Execute **one phase at a time**; do not start the next phase without explicit instruction. Each phase must leave the repository coherent and tests runnable.

### VY1 — Database-backed catalog listing

- **Objective:** Render published books from DB with pagination.
- **Prerequisites:** B5/B8 books; B9 catalog controller.
- **Related UC:** UC-04
- **Files to inspect:** Book/Category models, catalog view, B8 data.
- **Allowed changes:** Catalog controllers/views/tests.
- **Tasks:** Query published+visible; pagination; resources/views/publisher/category; page size/UI preserved; failure state.
- **Integration dependencies:** Dimas/Aprila data.
- **Required tests:** Visibility, pagination, empty, query failure, no private leak.
- **Acceptance:** Canonical published catalog.
- **Deliverable:** Catalog listing + tests.
- **Out of scope:** Search/filters.

### VY2 — Search/filter/sort/pagination

- **Objective:** Server-side search/category/price/sort with validated params.
- **Prerequisites:** VY1; fulltext index; D-05.
- **Related UC:** UC-05/21
- **Files to inspect:** catalog view/filters/JS, Book indexes.
- **Allowed changes:** Catalog query/request/view/JS/tests.
- **Tasks:** Validate query; title/author fulltext; categories; price; sort; facets; empty state; preserve UI.
- **Integration dependencies:** D-05 approved many-to-many.
- **Required tests:** Search, filters, sort, empty, invalid params, pagination links.
- **Acceptance:** Canonical queries; no client-only hiding.
- **Deliverable:** Search/filter + tests.
- **Out of scope:** New filters not in requirements.

### VY3 — Book detail integration

- **Objective:** DB-backed detail with resources/views/publisher/categories/review aggregate.
- **Prerequisites:** VY1; review aggregate contract.
- **Related UC:** UC-06
- **Files to inspect:** BookController show, detail views, Review.
- **Allowed changes:** Detail controller/view/tests.
- **Tasks:** Slug lookup; 404; metadata; categories; rating/count from visible reviews; price/availability.
- **Integration dependencies:** Falih review visibility.
- **Required tests:** Found/404, visibility, aggregate accuracy, no draft leak.
- **Acceptance:** Canonical detail; 404 correct.
- **Deliverable:** Detail + tests.
- **Out of scope:** Review CRUD.

### VY4 — Preview integration

- **Objective:** Per-book public preview without paid file exposure.
- **Prerequisites:** Preview asset design/storage; legal sample content.
- **Related UC:** UC-08
- **Files to inspect:** preview view/fixture, Book preview_path, protected storage.
- **Allowed changes:** Preview controller/view/asset route/tests.
- **Tasks:** Authorized sample path; no full file; fallback only when explicitly no preview (documented).
- **Integration dependencies:** Asset availability.
- **Required tests:** Preview exists/missing; no full-file URL; visibility.
- **Acceptance:** Public sample only.
- **Deliverable:** Preview + tests.
- **Out of scope:** Reader.

### VY5 — Viewing history (conditional)

- **Objective:** Implement only if D-30 approved with schema.
- **Prerequisites:** Schema/contract approval; currently deferred.
- **Related UC:** UC-27
- **Files to inspect:** D-30 docs; no table.
- **Allowed changes:** None until approved.
- **Tasks:** Document BLOCKED; do not create migration/table.
- **Integration dependencies:** Requirement/schema.
- **Required tests:** N/A.
- **Acceptance:** No speculative table.
- **Deliverable:** Blocker note or approved implementation.
- **Out of scope:** Improvised schema.

### VY6 — Visibility/security tests & handoff

- **Objective:** Consolidate catalog tests/handoff.
- **Prerequisites:** VY1–VY4.
- **Related UC:** all
- **Files to inspect:** tests/query.
- **Allowed changes:** Tests/handoff.
- **Tasks:** Run domain tests; document preview/history gaps.
- **Integration dependencies:** None.
- **Required tests:** Relevant suites.
- **Acceptance:** Green; handoff.
- **Deliverable:** Handoff.
- **Out of scope:** Admin/publisher CRUD.


## 11. Testing Requirements

- Published-only visibility.
- Search/filter/sort validation and pagination.
- Detail 404/aggregate.
- Preview no paid file.
- No draft/archived leak.

Use Pest/PHPUnit and the B4 test database guard. No SQLite substitution, no weakened assertions, no fabricated results. Report `PASSED/FAILED/NOT EXECUTED/BLOCKED`.

## 12. Acceptance Criteria

- Public catalog canonical.
- No restricted leak.
- Search/filters server-side.
- Preview safe.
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
- Menambah filter/route tidak sesuai requirement.
- Mengirim seluruh buku lalu hide via JS.
- Membuat viewing-history table tanpa approval.

## 14. Integration Handoff Requirements

Gunakan `07-feature-handoff-template.md`. Sertakan provider/consumer contract, test evidence, shared change requests, remaining blockers.

## 15. Unresolved Requirements

- D-30 viewing history deferred.
- Preview asset availability.
- Rating aggregation policy visibility.

## Commands (B10)

```powershell
- Environment check: `powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\check-environment.ps1`
- Setup: `powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\setup-local.ps1`
- Seeding: `php artisan db:seed --class=DevelopmentSeeder` (after local `DEVELOPMENT_SEED_*` config)
- Run: `php artisan serve` + `npm run dev`
- Tests: `php artisan test` (disposable `ikapi_marketplace_test`)
```
