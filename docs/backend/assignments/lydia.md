# PIC Assignment — Lydia Marla Tadung

> Branch: `lydia` · Assignment version: B11. Read root `AGENTS.md` first. Source code is the source of truth; this document scopes work, it does not implement it.

## 1. Official Scope

- **PIC:** Lydia Marla Tadung
- **Branch:** `lydia`
- **Assigned UC:** UC-42, UC-43, UC-44, UC-45, UC-46, UC-41
- **Domain:** Administrative catalog, agenda/news, review moderation, withdrawal processing
- **Out of scope:** Publisher book CRUD (Dimas), buyer content display (Aprila), payment/order creation (Ghazy), admin auth/account (Devina).

## 2. Use Case Requirements

| UC | Official description | Required backend behavior | Current status |
|---|---|---|---|
| UC-42 | Moderasi ulasan & komentar | Moderation actions with visibility/audit. | Simulation. |
| UC-43 | Pantau transaksi & aktivitas global | Canonical aggregates/audit, filters/pagination. | Fixture. |
| UC-44 | Proses pencairan penerbit | Admin transitions/reservation/evidence. | Simulation. |
| UC-45 | Unggah bukti transfer pencairan | Actor conflict: doc=admin, UI=publisher; resolve before implementation. | No admin upload. |
| UC-46 | Kelola agenda & berita | CRUD/publish lifecycle; individual definition unavailable. | No admin module. |
| UC-41 | Kelola katalog global (take down) | Moderation state/audit; preserve purchases. | Simulation |

## 3. Feature Boundaries

**In scope:** Admin catalog moderation, event/news management, review moderation, withdrawal processing, admin monitoring.

**Explicitly out of scope:** Publisher book CRUD (Dimas), buyer content display (Aprila), payment/order creation (Ghazy), admin auth/account (Devina).

## 4. Current Implementation Status

| Area | Actual current state | Missing business implementation |
|---|---|---|
| Admin catalog | `Admin\CatalogPageController`, `resources/views/admin/catalog.blade.php`, `resources/js/ikapi/p9/catalog.js` | Moderation actions |
| Moderation | `Admin\ReviewModerationPageController`, `resources/js/ikapi/p9/review-moderation.js` | Queries/actions |
| Payouts | `Admin\PayoutPageController`, `resources/js/ikapi/p9/payouts.js` | Processing |
| Monitoring | `Admin\MonitoringPageController`, `resources/js/ikapi/p9/monitoring.js` | Canonical aggregates |
| Agenda/news admin | No admin route; `Content\AgendaController` public only | CRUD/publish |

B9 shared identity/layout/routes are available. Demo modules run only when `App\Support\Frontend\DemoPreview::enabled()` is true; production is hard-off. Do not treat fixtures/localStorage as authoritative after integration.

## 5. Shared Foundation Dependencies

- **Models/relationships:** `Book`, `Category`, `Review`, `ContentReport`, `Withdrawal`, `WithdrawalStatusHistory`, `PublisherEarning`, `Event`, `NewsArticle`, `Order`, `Payment`, `AdminAuditLog`
- **Enums:** `BookStatus`, `ReviewStatus`, `ReportStatus`, `WithdrawalStatus`, `EarningStatus`, `ContentStatus`
- **Authentication:** B6 session (`POST /masuk`, `POST /keluar`, `auth`, `active`).
- **Authorization:** `BookPolicy`, `ReviewPolicy`, `ContentReportPolicy`, `WithdrawalPolicy`, `EventPolicy`, `NewsArticlePolicy`, `CategoryPolicy`, `AdminAuditLogPolicy`
- **Shared utilities:** `resources/js/ikapi/shared/http.js`, `form-errors.js`, `notifications.js`, `session-context.js`; `x-ikapi.form-field`; session-aware layouts.
- **Contracts:** B3 C-18/C-21/C-22; B8 MOD/WDR/AGD/NEWS; D-13/D-14 unresolved.
- **Development scenarios:** MOD-01/02, WDR-01..05, AGD-01..05, NEWS-01..04, BOOK-15, REV-04.

Do not add migrations/models/enums/auth/authz/seeders for these.

## 6. Actual Source Code Entry Points

| Route / file | Actual implementation | Status |
|---|---|---|
| `GET /resources/views/admin/katalog` | `Admin\CatalogPageController@index` | fixture |
| `GET /resources/views/admin/moderasi-ulasan` | `Admin\ReviewModerationPageController@index` | fixture |
| `GET /resources/views/admin/monitoring` | `Admin\MonitoringPageController@index` | fixture |
| `GET /resources/views/admin/pencairan` | `Admin\PayoutPageController@index` | fixture |
| `GET /resources/views/admin/komunitas`, `/resources/views/admin/moderasi-diskusi` | `Admin\CommunityPageController` | unassigned/blocked |
| `GET /agenda`, `/agenda/{event}` | `Content\AgendaController` | Lydia manage/Aprila display |

## 7. File Ownership

**Owned / primary:** `Admin\CatalogPageController`, `Admin\ReviewModerationPageController`, `Admin\PayoutPageController`, `Admin\MonitoringPageController`, `routes/web/admin.php` Lydia routes, `resources/views/admin/*` views, `resources/js/ikapi/p9/{catalog,review-moderation,payouts,monitoring}.js`, content admin controllers/routes/views (new), `Content\AgendaController` shared.

**Shared/coordinate:** `routes/web/admin.php`, admin layout/sidebar, `Content\AgendaController` (Aprila display), models/policies, `resources/views/admin/communities.blade.php` (unassigned).

**Protected:** migrations, `app/Models`, `app/Enums`, middleware, policies, `routes/web.php` registration, layouts/header/sidebar, `app.js`/shared JS, setup scripts, lockfiles, test isolation. See `02-file-ownership-matrix.md` and `04-shared-foundation-change-policy.md`.

## 8. Cross-PIC Integration Contracts

| Dependency | Provider | Contract / source | Consumer responsibility |
|---|---|---|---|
| Withdrawals | Dimas | C-18 | Lydia processes only valid requests |
| Orders/payments | Ghazy | C-15 | Lydia reads canonical data |
| Reviews | Falih | C-19 | Lydia moderates visibility |
| Public content | Aprila | C-22 | Lydia publishes canonical content |

Do not create a second authority for cart, order, payment, entitlement or financial records. If a contract is missing, document the blocker instead of inventing a parallel implementation.

## 9. Development Accounts and Scenarios

Pending/actioned reports; hidden review; taken-down book; withdrawal states; events/news statuses. Admin account `admin@example.test`.

Accounts/passwords: `docs/backend/development-data/04-development-accounts.md` (password from local `.env`, never committed). Scenarios: `docs/backend/development-data/05-scenario-catalog.md`.

## 10. Implementation Roadmap

Execute **one phase at a time**; do not start the next phase without explicit instruction. Each phase must leave the repository coherent and tests runnable.

### LY1 — Administrative catalog moderation

- **Objective:** Take down/restore with reason/audit and catalog visibility.
- **Prerequisites:** Book model/policy; B8 taken_down book.
- **Related UC:** UC-41
- **Files to inspect:** Book status, admin catalog view/JS, BookPolicy.
- **Allowed changes:** Admin catalog controller/request/routes/tests/JS.
- **Tasks:** Admin-only; valid status transitions; reason/audit; preserve entitlements/history; public visibility.
- **Integration dependencies:** Vayola catalog query; Dimas ownership.
- **Required tests:** Non-admin denied; transition; visibility; entitlements unchanged.
- **Acceptance:** Moderation state correct/audited.
- **Deliverable:** Catalog moderation + tests.
- **Out of scope:** Publisher editing.

### LY2 — Agenda management

- **Objective:** Admin CRUD/publish events with date validation.
- **Prerequisites:** Event model/policy; UC-46 definition clarification.
- **Related UC:** UC-46
- **Files to inspect:** Event, migration, public agenda controller/views, admin patterns.
- **Allowed changes:** Admin content controller/request/routes/views/tests.
- **Tasks:** CRUD/publish/draft/archive; ends>=starts; cover; author.
- **Integration dependencies:** Aprila public display.
- **Required tests:** Validation/status/authorization/not-found/public visibility.
- **Acceptance:** Canonical events; public only published.
- **Deliverable:** Agenda admin + tests.
- **Out of scope:** Event registration (deferred).

### LY3 — News management

- **Objective:** Admin CRUD/publish news.
- **Prerequisites:** NewsArticle model/policy.
- **Related UC:** UC-46
- **Files to inspect:** NewsArticle, public agenda views.
- **Allowed changes:** Admin news controller/request/routes/views/tests.
- **Tasks:** CRUD/publish/draft/archive; published_at; author; excerpt.
- **Integration dependencies:** Aprila display.
- **Required tests:** Validation/status/authorization/public visibility.
- **Acceptance:** Canonical news.
- **Deliverable:** News admin + tests.
- **Out of scope:** External CMS.

### LY4 — Review & comment moderation

- **Objective:** Moderate published/hidden/removed + reports with audit.
- **Prerequisites:** Review/Report models/policies; B8 reports.
- **Related UC:** UC-42
- **Files to inspect:** ReviewPolicy, ContentReportPolicy, views/JS.
- **Allowed changes:** Admin moderation controller/request/routes/tests.
- **Tasks:** Hide/remove/restore per policy; handle reports; preserve reviewer; audit.
- **Integration dependencies:** Falih reviews; public visibility.
- **Required tests:** Non-admin; transitions; report handling; rating visibility.
- **Acceptance:** Visibility consistent; audit.
- **Deliverable:** Moderation + tests.
- **Out of scope:** Editing review content.

### LY5 — Withdrawal processing

- **Objective:** Process requests with valid transitions/reservation/evidence.
- **Prerequisites:** Dimas withdrawals; D-13/D-14; policy.
- **Related UC:** UC-44/45
- **Files to inspect:** Withdrawal/History/Earning, payout view/JS, C-18.
- **Allowed changes:** Admin payout controller/request/service/routes/tests.
- **Tasks:** Admin-only; requested→under_review→approved/rejected→completed; reservation release/withdraw; reason; proof per D-14; duplicate guard; audit.
- **Integration dependencies:** D-14 unresolved; bank snapshot.
- **Required tests:** Transitions, concurrency, duplicate, balance, proof, authorization.
- **Acceptance:** No duplicate financial effects; valid state machine.
- **Deliverable:** Processing + tests (D-14 blocker noted).
- **Out of scope:** External payout provider.

### LY6 — Monitoring, authorization & handoff

- **Objective:** Canonical monitoring aggregates + admin security tests/handoff.
- **Prerequisites:** LY1–LY5.
- **Related UC:** UC-43
- **Files to inspect:** Orders/payments/audit, monitoring view/JS.
- **Allowed changes:** Monitoring controller/tests/handoff.
- **Tasks:** Aggregates from canonical data; filters/pagination; admin-only; no financial invention.
- **Integration dependencies:** Ghazy/Dimas data.
- **Required tests:** Access, aggregates, filters, no cross-data leak.
- **Acceptance:** Canonical monitoring; admin-only.
- **Deliverable:** Monitoring + handoff.
- **Out of scope:** Business analytics beyond UC.


## 11. Testing Requirements

- Admin authorization for all actions.
- Catalog status/visibility/history.
- Event/news validation/status.
- Review moderation/report handling.
- Withdrawal transitions/reservation/duplicate/proof.
- Monitoring aggregates.

Use Pest/PHPUnit and the B4 test database guard. No SQLite substitution, no weakened assertions, no fabricated results. Report `PASSED/FAILED/NOT EXECUTED/BLOCKED`.

## 12. Acceptance Criteria

- Non-admin denied.
- Historical purchases preserved.
- Content lifecycle valid.
- Moderation visibility consistent.
- No duplicate financial effects.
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
- Memproses payout nyata/provider.
- Mengubah review sebagai reviewer.
- Membuat content store kedua.
- Mengambil alih publisher book CRUD.

## 14. Integration Handoff Requirements

Gunakan `07-feature-handoff-template.md`. Sertakan provider/consumer contract, test evidence, shared change requests, remaining blockers.

## 15. Unresolved Requirements

- **UC-41 ownership ambiguity:** B1 detailed mapping and Lydia's scope include UC-41 (administrative catalog), while the official summary table lists it under Devina. This assignment follows B1/Lydia; do not implement UC-41 until the coordinator decides.


- UC-45 actor conflict/D-14.
- UC-46 no individual definition.
- Community schema/owner.
- D-13 minimum, D-17 refund.

## Commands (B10)

```powershell
- Environment check: `powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\check-environment.ps1`
- Setup: `powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\setup-local.ps1`
- Seeding: `php artisan db:seed --class=DevelopmentSeeder` (after local `DEVELOPMENT_SEED_*` config)
- Run: `php artisan serve` + `npm run dev`
- Tests: `php artisan test` (disposable `ikapi_marketplace_test`)
```
