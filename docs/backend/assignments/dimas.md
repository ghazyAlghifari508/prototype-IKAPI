# PIC Assignment — Dimas Setiawan Situmorang

> Branch: `dimas` · Assignment version: B11. Read root `AGENTS.md` first. Source code is the source of truth; this document scopes work, it does not implement it.

## 1. Official Scope

- **PIC:** Dimas Setiawan Situmorang
- **Branch:** `dimas`
- **Assigned UC:** UC-30, UC-31, UC-32, UC-35, UC-36, UC-38
- **Domain:** Publisher profile, books, finance, withdrawal request, review replies
- **Out of scope:** Withdrawal processing (Lydia), publisher approval (Devina), purchases/checkout (Ghazy), publisher orders listing (Aprila), catalog public UI (Vayola).

## 2. Use Case Requirements

| UC | Official description | Required backend behavior | Current status |
|---|---|---|---|
| UC-30 | Profil & nomor rekening | Persist publisher profile/bank with encryption/ownership. | Simulation. |
| UC-31 | Dashboard & grafik penjualan | Aggregate canonical paid order items/earnings. | Static UI. |
| UC-32 | Upload & kelola buku | Book CRUD/status/cover/preview/private file. | Simulation. |
| UC-35 | Invoice pesanan penerbit | Invoice from canonical order data (shared with Devina). | HTML sheet. |
| UC-36 | Ajukan pencairan | Withdrawal request/reservation per contract. | Simulation. |
| UC-38 | Balas ulasan | Publisher reply with book ownership. | Simulation. |

## 3. Feature Boundaries

**In scope:** Publisher profile/bank, book management, sales reporting, withdrawal request, review replies, publisher invoice use case.

**Explicitly out of scope:** Withdrawal processing (Lydia), publisher approval (Devina), purchases/checkout (Ghazy), publisher orders listing (Aprila), catalog public UI (Vayola).

## 4. Current Implementation Status

| Area | Actual current state | Missing business implementation |
|---|---|---|
| Publisher pages | `Publisher\*` controllers, `resources/views/publisher/*` views, `resources/js/ikapi/p8/*` | Persistence/queries |
| Books | `Book`, categories, `resources/views/publisher/books.blade.php` UI | CRUD/assets/status |
| Finance | `PublisherEarning`, `Withdrawal`, finance UI/JS | Balances/request |
| Invoice | `Publisher\InvoicePageController` | Server invoice/PDF |

B9 shared identity/layout/routes are available. Demo modules run only when `App\Support\Frontend\DemoPreview::enabled()` is true; production is hard-off. Do not treat fixtures/localStorage as authoritative after integration.

## 5. Shared Foundation Dependencies

- **Models/relationships:** `PublisherProfile`, `PublisherBankAccount`, `Book`, `Category`, `Order`, `OrderItem`, `PublisherEarning`, `Withdrawal`, `WithdrawalStatusHistory`, `Review`, `ReviewReply`
- **Enums:** `PublisherStatus`, `BookStatus`, `EarningStatus`, `WithdrawalStatus`, `ReviewStatus`
- **Authentication:** B6 session (`POST /masuk`, `POST /keluar`, `auth`, `active`).
- **Authorization:** `PublisherProfilePolicy`, `PublisherBankAccountPolicy`, `BookPolicy`, `PublisherEarningPolicy`, `WithdrawalPolicy`, `ReviewReplyPolicy`
- **Shared utilities:** `resources/js/ikapi/shared/http.js`, `form-errors.js`, `notifications.js`, `session-context.js`; `x-ikapi.form-field`; session-aware layouts.
- **Contracts:** B3 C-05/C-06/C-16/C-17/C-18/C-20; B8 PUB/FIN/WDR.
- **Development scenarios:** PUB-01..06, BOOK ownership, FIN-01..04, WDR-01..05, REV replies.

Do not add migrations/models/enums/auth/authz/seeders for these.

## 6. Actual Source Code Entry Points

| Route / file | Actual implementation | Status |
|---|---|---|
| `GET /penerbit` | `Publisher\DashboardController@index` | fixture |
| `/penerbit/buku` | `Publisher\BookPageController@index` | fixture |
| `/penerbit/pesanan` | `Publisher\OrderPageController@index` | Aprila listing |
| `/penerbit/keuangan` | `Publisher\FinancePageController@index` | simulation |
| `/penerbit/ulasan` | `Publisher\ReviewPageController@index` | simulation |
| `/penerbit/pengaturan` | `Publisher\ProfileSettingsPageController@index` | simulation |
| `/penerbit/invoice/{order?}` | `Publisher\InvoicePageController@show` | HTML sheet/shared |

## 7. File Ownership

**Owned / primary:** `Publisher\*` controllers except auth/status/invoice boundary, `routes/web/publisher.php` additions, `resources/views/publisher/*` views, `resources/js/ikapi/p8/*` (except invoice shared?), withdrawal/book tests.

**Shared/coordinate:** `Publisher\InvoicePageController` (Devina), `resources/views/publisher/orders.blade.php` (Aprila), layouts portal/sidebar, models/policies, `routes/web/publisher.php` registration.

**Protected:** migrations, `app/Models`, `app/Enums`, middleware, policies, `routes/web.php` registration, layouts/header/sidebar, `app.js`/shared JS, setup scripts, lockfiles, test isolation. See `02-file-ownership-matrix.md` and `04-shared-foundation-change-policy.md`.

## 8. Cross-PIC Integration Contracts

| Dependency | Provider | Contract / source | Consumer responsibility |
|---|---|---|---|
| Paid transactions | Ghazy | C-09/C-12/C-17 | Consume canonical paid items only |
| Publisher approval | Devina | PublisherStatus | Dimas consumes approved state |
| Withdrawal processing | Lydia | C-18 | Dimas creates request; Lydia processes |
| Review data | Falih | C-19 | Dimas replies; no review edit |

Do not create a second authority for cart, order, payment, entitlement or financial records. If a contract is missing, document the blocker instead of inventing a parallel implementation.

## 9. Development Accounts and Scenarios

`publisher.a@example.test`/`b`/`c`/`d`, pending/rejected; synthetic bank accounts; paid COM by publisher; earnings/withdrawals. Fee is 0 placeholder (D-12), not policy.

Accounts/passwords: `docs/backend/development-data/04-development-accounts.md` (password from local `.env`, never committed). Scenarios: `docs/backend/development-data/05-scenario-catalog.md`.

## 10. Implementation Roadmap

Execute **one phase at a time**; do not start the next phase without explicit instruction. Each phase must leave the repository coherent and tests runnable.

### DM1 — Publisher profile & bank accounts

- **Objective:** Persist own profile/bank with masking/encryption.
- **Prerequisites:** B5/B7/B8; policy ownership.
- **Related UC:** UC-30
- **Files to inspect:** PublisherProfile/BankAccount models, settings view/JS, policies.
- **Allowed changes:** Publisher profile controller/requests/routes/views/JS/tests.
- **Tasks:** GET/PUT approved fields; bank encryption via cast; primary account; validation; no cross-publisher.
- **Integration dependencies:** D-10 verification policy.
- **Required tests:** Ownership, validation, masked output, encrypted storage, cross-publisher denial.
- **Acceptance:** Only owner updates; sensitive fields safe.
- **Deliverable:** Profile/bank + tests.
- **Out of scope:** Bank verification provider.

### DM2 — Publisher book management

- **Objective:** Implement book create/update/publish/archive with assets.
- **Prerequisites:** DM1; storage config; BookPolicy.
- **Related UC:** UC-32
- **Files to inspect:** Book model/migration, publisher books view/JS, categories, storage.
- **Allowed changes:** Publisher book controllers/requests/routes/views/JS/tests.
- **Tasks:** Validate fields; slug uniqueness; categories; cover/preview; protected file; status transitions; preserve order snapshots.
- **Integration dependencies:** Vayola catalog display; D-15 pre-publication verification unresolved.
- **Required tests:** Ownership; validation; status transitions; file privacy; category attach; no historical mutation.
- **Acceptance:** Publisher-only CRUD; catalog visibility correct; assets safe.
- **Deliverable:** Book management + tests.
- **Out of scope:** Admin take-down (Lydia).

### DM3 — Publisher dashboard & sales reporting

- **Objective:** Aggregate canonical paid order items/earnings per publisher.
- **Prerequisites:** DM2; Ghazy paid data; finance contract.
- **Related UC:** UC-31
- **Files to inspect:** Order/OrderItem/Earning, dashboard view/JS, contracts C-17.
- **Allowed changes:** Publisher dashboard controller/query/tests/views.
- **Tasks:** Filter by publisher_profile_id; gross/net; dates; no cross-publisher; no invented fee.
- **Integration dependencies:** D-12/D-18 values.
- **Required tests:** Attribution, multi-publisher order, totals, isolation, empty state.
- **Acceptance:** Canonical data; no client totals.
- **Deliverable:** Sales reporting + tests.
- **Out of scope:** Platform-wide analytics (Lydia).

### DM4 — Withdrawal request

- **Objective:** Create withdrawal with available balance/reservation per approved rule.
- **Prerequisites:** DM3; C-18; D-13/D-18 decisions.
- **Related UC:** UC-36
- **Files to inspect:** Earning/Withdrawal models, finance view/JS, policy.
- **Allowed changes:** Publisher finance controller/request/service/routes/tests.
- **Tasks:** Compute available; validate min/amount; lock/reserve earnings; snapshot bank; requested status; duplicate/concurrency safety.
- **Integration dependencies:** D-13/D-18; Lydia processing.
- **Required tests:** Insufficient balance, minimum, concurrency, reservation, ownership, duplicate.
- **Acceptance:** No overspend/duplicate; canonical state.
- **Deliverable:** Withdrawal creation + tests.
- **Out of scope:** Payout/provider.

### DM5 — Publisher review replies

- **Objective:** Reply once to reviews of owned books.
- **Prerequisites:** Falih reviews; C-20.
- **Related UC:** UC-38
- **Files to inspect:** ReviewReply model/policy, publisher reviews view/JS.
- **Allowed changes:** Publisher review controller/request/routes/views/tests.
- **Tasks:** Verify book ownership/approved publisher; one reply per review; body validation.
- **Integration dependencies:** Falih review data; Lydia moderation.
- **Required tests:** Owner reply; foreign book denied; duplicate denied; hidden review behavior.
- **Acceptance:** Authorized reply persisted.
- **Deliverable:** Replies + tests.
- **Out of scope:** Editing buyer review.

### DM6 — Invoice use case + finance integrity/handoff

- **Objective:** Coordinate publisher invoice from canonical order and finish finance tests/handoff.
- **Prerequisites:** DM1–DM5; Devina invoice boundary.
- **Related UC:** UC-35
- **Files to inspect:** Invoice controller/view, order snapshots, C-16.
- **Allowed changes:** Invoice publisher side/tests/handoff (coordinate Devina).
- **Tasks:** Use historical snapshots; authorize publisher-owned order items; no current-price substitution.
- **Integration dependencies:** Devina rendering/PDF.
- **Required tests:** Ownership, snapshot values, no cross-publisher.
- **Acceptance:** Invoice data authorized/consistent.
- **Deliverable:** Invoice integration + handoff.
- **Out of scope:** Buyer invoice (Devina).


## 11. Testing Requirements

- Profile/bank ownership/encryption.
- Book CRUD/status/assets/categories.
- Sales attribution/isolation.
- Withdrawal balance/min/concurrency/idempotency.
- Reply ownership/duplicate.
- Invoice snapshot/ownership.

Use Pest/PHPUnit and the B4 test database guard. No SQLite substitution, no weakened assertions, no fabricated results. Report `PASSED/FAILED/NOT EXECUTED/BLOCKED`.

## 12. Acceptance Criteria

- Cross-publisher isolation.
- Protected files private.
- Historical snapshots preserved.
- Canonical finance.
- No invented fee/commission.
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
- Memproses withdrawal (Lydia) atau membuat payout provider.
- Menghitung sales dari seluruh order tanpa item attribution.
- Mengubah review content.

## 14. Integration Handoff Requirements

Gunakan `07-feature-handoff-template.md`. Sertakan provider/consumer contract, test evidence, shared change requests, remaining blockers.

## 15. Unresolved Requirements

- D-12 fee, D-13 minimum, D-14 proof, D-18 availability, D-15 pre-publish verification, D-10 bank verification.

## Commands (B10)

```powershell
- Environment check: `powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\check-environment.ps1`
- Setup: `powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\setup-local.ps1`
- Seeding: `php artisan db:seed --class=DevelopmentSeeder` (after local `DEVELOPMENT_SEED_*` config)
- Run: `php artisan serve` + `npm run dev`
- Tests: `php artisan test` (disposable `ikapi_marketplace_test`)
```
