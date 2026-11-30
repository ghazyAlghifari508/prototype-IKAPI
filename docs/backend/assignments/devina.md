# PIC Assignment — Devina Budianti Poetri

> Branch: `devina` · Assignment version: B11. Read root `AGENTS.md` first. Source code is the source of truth; this document scopes work, it does not implement it.

## 1. Official Scope

- **PIC:** Devina Budianti Poetri
- **Branch:** `devina`
- **Assigned UC:** UC-22, UC-23, UC-39, UC-40, UC-41
- **Domain:** Invoice, personal library, administrator identity, publisher verification, account activation
- **Out of scope:** Checkout/payment (Ghazy), library search (Aprila), publisher book CRUD (Dimas), admin catalog/content/moderation (Lydia), withdrawal processing (Lydia).

## 2. Use Case Requirements

| UC | Official description | Required backend behavior | Current status |
|---|---|---|---|
| UC-22 | Unduh invoice pembelian (PDF) | Derived invoice from canonical order/payment; authorized download. | No route. |
| UC-23 | Perpustakaan pribadi | Entitlement-backed library display. | Static DOM. |
| UC-39 | Login administrator | Shared B6 + role admin; no second auth. | Backend login exists. |
| UC-40 | Kelola akun pengguna (approve penerbit, aktif/nonaktif) | Status transitions + verification history + audit; email policy. | Simulation. |
| UC-41 | Kelola katalog global (take down) | Book moderation state; preserve history. | Simulation. |

## 3. Feature Boundaries

**In scope:** Buyer invoice, library page, admin login completion, publisher verification, account activation.

**Explicitly out of scope:** Checkout/payment (Ghazy), library search (Aprila), publisher book CRUD (Dimas), admin catalog/content/moderation (Lydia), withdrawal processing (Lydia).

## 4. Current Implementation Status

| Area | Actual current state | Missing business implementation |
|---|---|---|
| Invoice | `Publisher\InvoicePageController`; no buyer invoice route | Buyer invoice/PDF |
| Library | `Library\LibraryPageController`, `resources/views/buyer/library/*`, `resources/js/ikapi/p6/library/*` | Entitlement query |
| Admin login | `Admin\AuthPageController` + B6 portal=admin | Feature completion/tests |
| Admin users | `Admin\UserPageController`, `resources/views/admin/users.blade.php`, `resources/js/ikapi/p9/users.js` | Verification/status |
| Admin catalog | `Admin\CatalogPageController` (Lydia UC-41) | Coordination |

B9 shared identity/layout/routes are available. Demo modules run only when `App\Support\Frontend\DemoPreview::enabled()` is true; production is hard-off. Do not treat fixtures/localStorage as authoritative after integration.

## 5. Shared Foundation Dependencies

- **Models/relationships:** `Order`, `OrderItem`, `Payment`, `BookEntitlement`, `Book`, `User`, `PublisherProfile`, `PublisherVerification`, `AdminAuditLog`
- **Enums:** `OrderStatus`, `PaymentStatus`, `EntitlementStatus`, `PublisherStatus`, `AccountStatus`, `UserRole`, `BookStatus`
- **Authentication:** B6 session (`POST /masuk`, `POST /keluar`, `auth`, `active`).
- **Authorization:** `OrderPolicy`, `BookEntitlementPolicy`, `UserPolicy`, `PublisherProfilePolicy`, `PublisherVerificationPolicy`, `BookPolicy`
- **Shared utilities:** `resources/js/ikapi/shared/http.js`, `form-errors.js`, `notifications.js`, `session-context.js`; `x-ikapi.form-field`; session-aware layouts.
- **Contracts:** B3 C-13/C-15/C-16/C-03/C-24; B8 LIB, PUB-05/06, paid COM.
- **Development scenarios:** Paid COM, LIB-01/02, PUB-05/06, ACC-ADMIN/INACTIVE, AGD?

Do not add migrations/models/enums/auth/authz/seeders for these.

## 6. Actual Source Code Entry Points

| Route / file | Actual implementation | Status |
|---|---|---|
| `GET /akun/perpustakaan` | `Library\LibraryPageController@index` | fixture |
| `GET /penerbit/invoice/{order?}` | `Publisher\InvoicePageController@show` | HTML sheet/shared Dimas |
| `GET /resources/views/admin/masuk` | `Admin\AuthPageController@show` | page only |
| `POST /masuk` portal=admin | B6 `Auth\LoginController` | IMPLEMENTED |
| `GET /resources/views/admin/pengguna` | `Admin\UserPageController@index` | fixture |
| `GET /resources/views/admin/katalog` | `Admin\CatalogPageController@index` | Lydia UC-41 |

## 7. File Ownership

**Owned / primary:** `Library\LibraryPageController`, `routes/web/library.php`, library views, `Publisher\InvoicePageController` resources/views/buyer/publisher boundary, `Admin\UserPageController`, `Admin\AuthPageController`, `routes/web/admin.php` account routes, `resources/js/ikapi/p6/library/*`, `resources/js/ikapi/p8/invoice.js`, `resources/js/ikapi/p9/{login,users}.js`.

**Shared/coordinate:** `Publisher\*` invoice boundary (Dimas UC-35), admin catalog (Lydia), layouts, policies, models, routes registration.

**Protected:** migrations, `app/Models`, `app/Enums`, middleware, policies, `routes/web.php` registration, layouts/header/sidebar, `app.js`/shared JS, setup scripts, lockfiles, test isolation. See `02-file-ownership-matrix.md` and `04-shared-foundation-change-policy.md`.

## 8. Cross-PIC Integration Contracts

| Dependency | Provider | Contract / source | Consumer responsibility |
|---|---|---|---|
| Paid orders/payments | Ghazy | C-15/C-16 | Devina consumes paid source |
| Library search | Aprila | C-13/C-14 | Shared entitlement dataset |
| Catalog moderation | Lydia | BookStatus | Devina account/admin only |
| Publisher approval | Devina | C-03 | Dimas/Fadli consume status |

Do not create a second authority for cart, order, payment, entitlement or financial records. If a contract is missing, document the blocker instead of inventing a parallel implementation.

## 9. Development Accounts and Scenarios

Paid orders `DEV-ORD-0002/0007/0008/0009/0010`; entitlements; `buyer.empty`; pending/rejected publishers; admin account. Invoice derived from order snapshots, no invoice table.

Accounts/passwords: `docs/backend/development-data/04-development-accounts.md` (password from local `.env`, never committed). Scenarios: `docs/backend/development-data/05-scenario-catalog.md`.

## 10. Implementation Roadmap

Execute **one phase at a time**; do not start the next phase without explicit instruction. Each phase must leave the repository coherent and tests runnable.

### DV1 — Buyer invoice

- **Objective:** Derived invoice with authorized route and historical values.
- **Prerequisites:** Paid order data; C-16; PDF tooling decision.
- **Related UC:** UC-22
- **Files to inspect:** Order/items/payments, invoice views, B2 D-08, contracts.
- **Allowed changes:** Invoice controller/route/view/tests (buyer).
- **Tasks:** Authorize owner/admin; use snapshots; invoice identifier; print/download if approved; no invoice table.
- **Integration dependencies:** Ghazy paid status; PDF library decision.
- **Required tests:** Ownership, unpaid access, totals/snapshots, not found.
- **Acceptance:** Only authorized invoice; historical values.
- **Deliverable:** Invoice + tests.
- **Out of scope:** Publisher invoice (Dimas).

### DV2 — Personal library

- **Objective:** Display active entitlements with owner/source.
- **Prerequisites:** B8 entitlements; B7; C-13.
- **Related UC:** UC-23
- **Files to inspect:** Library controller/views/JS, `BookEntitlementPolicy`, reader handoff.
- **Allowed changes:** Library controller/query/views/tests.
- **Tasks:** Query own active entitlements; book metadata; empty state; reader link respecting gate; never grant entitlements (the only writer is Ghazy's verified fulfillment transaction).
- **Integration dependencies:** Ghazy entitlement grant; Falih reader.
- **Required tests:** Ownership, empty, revoked excluded, no cross-buyer.
- **Acceptance:** Canonical entitlements only.
- **Deliverable:** Library + tests.
- **Out of scope:** Library search (Aprila) and reader.

### DV3 — Administrator login completion

- **Objective:** Complete admin login UX using B6 shared mechanism.
- **Prerequisites:** B6 tests; B7 role.
- **Related UC:** UC-39
- **Files to inspect:** Admin login view/JS, B6 LoginRequest/portal=admin.
- **Allowed changes:** Admin auth page/JS/tests.
- **Tasks:** Ensure portal=admin; remove demo admin session; role/status checks; redirect.
- **Integration dependencies:** None.
- **Required tests:** Admin success; buyer denied; inactive denied; no demo bypass.
- **Acceptance:** Shared B6 only; no second auth.
- **Deliverable:** Admin login + tests.
- **Out of scope:** Admin feature CRUD.

### DV4 — Publisher verification workflow

- **Objective:** Approve/reject pending publishers with history/audit.
- **Prerequisites:** DV3; policies; B8 pending/rejected.
- **Related UC:** UC-40
- **Files to inspect:** User/PublisherProfile/Verification/Audit, admin users view/JS.
- **Allowed changes:** Admin publisher controller/request/routes/views/tests.
- **Tasks:** Admin-only; valid transitions; approved_at; verification row/reason; audit; approval enables portal; email policy.
- **Integration dependencies:** Email decision; Fadli status page.
- **Required tests:** Non-admin denied; transitions; reason required; history; no self-approval.
- **Acceptance:** State machine enforced; audit; publisher eligibility correct.
- **Deliverable:** Verification + tests.
- **Out of scope:** Publisher profile edits (Dimas).

### DV5 — Account activation management

- **Objective:** Admin activate/deactivate/suspend with audit and session effects.
- **Prerequisites:** DV4; UserPolicy; B7 middleware.
- **Related UC:** UC-40
- **Files to inspect:** User model/policy, admin users UI, EnsureAccountIsActive.
- **Allowed changes:** Admin user controller/request/routes/tests.
- **Tasks:** Admin-only; status transitions; audit; no role escalation; preserve history; session invalidation documented.
- **Integration dependencies:** D-15 decision implemented by B7.
- **Required tests:** Inactive login/session; admin-only; self-deactivation policy; history retained.
- **Acceptance:** Eligibility enforced; no unauthorized role/status changes.
- **Deliverable:** Account management + tests.
- **Out of scope:** Admin-admin management unresolved.

### DV6 — Cross-feature tests & handoff

- **Objective:** Consolidate invoice/library/admin tests and handoff.
- **Prerequisites:** DV1–DV5.
- **Related UC:** all
- **Files to inspect:** Tests/policies.
- **Allowed changes:** Tests/handoff only.
- **Tasks:** Run B6/B7 + domain tests; document remaining.
- **Integration dependencies:** Ghazy/Dimas.
- **Required tests:** Relevant suites.
- **Acceptance:** Green; handoff.
- **Deliverable:** Handoff.
- **Out of scope:** Lydia admin features.


## 11. Testing Requirements

- Invoice ownership/snapshot.
- Library entitlement/empty/isolation.
- Admin login shared B6.
- Publisher verification transitions/audit.
- Account status restrictions/history.

Use Pest/PHPUnit and the B4 test database guard. No SQLite substitution, no weakened assertions, no fabricated results. Report `PASSED/FAILED/NOT EXECUTED/BLOCKED`.

## 12. Acceptance Criteria

- Invoice authorized/consistent.
- Library canonical.
- Admin uses B6/B7.
- Verification/account transitions valid.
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
- Membuat invoice table/entity baru tanpa requirement.
- Membuat admin auth kedua.
- Memberikan entitlement saat library dibuka.

## 14. Integration Handoff Requirements

Gunakan `07-feature-handoff-template.md`. Sertakan provider/consumer contract, test evidence, shared change requests, remaining blockers.

## 15. Unresolved Requirements

- **UC-41 ownership ambiguity:** the official summary table lists UC-41 under Devina, but B1 detailed mapping and Lydia's B11 scope place administrative catalog moderation under Lydia. Do not implement UC-41 until the coordinator decides. The rest of this assignment (UC-22/23/39/40) is unaffected.


- D-08 derived invoice confirmed; PDF library choice.
- D-14/D-15 email policies; admin-admin management; D-17 revocation.

## Commands (B10)

```powershell
- Environment check: `powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\check-environment.ps1`
- Setup: `powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\setup-local.ps1`
- Seeding: `php artisan db:seed --class=DevelopmentSeeder` (after local `DEVELOPMENT_SEED_*` config)
- Run: `php artisan serve` + `npm run dev`
- Tests: `php artisan test` (disposable `ikapi_marketplace_test`)
```
