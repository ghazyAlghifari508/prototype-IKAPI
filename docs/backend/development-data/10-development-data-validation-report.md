> **Retired:** the B8 development dataset and its per-domain seeders were replaced by a minimal three-account `DevelopmentSeeder`. See `docs/backend/development-data/04-development-accounts.md`. This document is kept as a historical record.

# B8 / 10 — Development Data Validation Report

Runtime: PHP 8.4.27, Laravel 13.42.0, MySQL 8.4.3, Windows. Test database: `ikapi_marketplace_test` (dedicated, `_test` suffix). Development database: `ikapi_marketplace` (local, verified empty before seeding).

## 0. Preflight conditions

| Component | Actual condition | Evidence | Required action |
|---|---|---|---|
| Branch | `feature/backend-foundation`, clean except user-owned p8 prompt edit | `git branch --show-current`, `git status --short` | none |
| Migrations | 29 applied on dev and test DB; 26 business migrations | `migrations` table, B4 handoff | none |
| Models / enums | 25 models, 12 enums, B5 completed | `app/Models`, `app/Enums` | add native `HasFactory` only |
| Authentication | B6 session login, active-account filter, admin portal role | `LoginRequest`, `LoginController` | none |
| Authorization | B7 policies, gates, middleware | `app/Policies`, `app/Http/Middleware` | none |
| Existing factory | only `UserFactory` | `database/factories` | extend + add business factories |
| Existing seeder | `DatabaseSeeder` no-op | `database/seeders` | keep default no-op; add guarded dev seeder |
| Fixtures | `resources/data/ikapi/*.json`, JS demo state intact | B1 inventory | reuse content; do not delete |
| Test DB | `ikapi_marketplace_test`, guarded | `phpunit.xml`, `tests/TestCase.php` | use it |
| Dev DB | `ikapi_marketplace`, 0 rows before B8 | `information_schema` counts | explicit opt-in seeding |
| Deferred schema | community, reading preferences, view history, event registration absent | `SchemaStructureTest` | do not seed |

## 1. Safety procedure before database tests

1. `phpunit.xml` forces `APP_ENV=testing`, `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_DATABASE=ikapi_marketplace_test`.
2. `tests/TestCase.php` refuses any connection whose database does not end in `_test` or whose host is not localhost.
3. The development database was inspected first: all business tables existed with 0 rows.
4. No `migrate:fresh`, `migrate:refresh`, `migrate:reset` or `db:wipe` was run against `ikapi_marketplace`.
5. The test database is disposable; `RefreshDatabase` is the only destructive mechanism used and only there.

## 2. Static checks

| Check | Command | Result | Evidence |
|---|---|---|---|
| PHP syntax | `php -l` on every new/changed PHP file | passed | no syntax errors |
| Formatting | `vendor/bin/pint --test app/Models database/factories database/seeders config/development-data.php tests/Feature/Factories tests/Feature/Seeders` | passed | no remaining style diff in B8 paths |
| Static analysis | `vendor/bin/phpstan analyse --memory-limit=1G` | passed | 0 errors, level 7, whole configured scope |

Repo-wide `pint --test` is not a valid gate for this branch because pre-existing B4 migration/test files are not Pint-clean; B8 did not reformat unrelated files.

## 3. Automated tests

| Suite | Command | Result |
|---|---|---|
| Factory tests | `php artisan test tests/Feature/Factories` | **9 passed, 88 assertions** |
| B8 seeder/dataset tests | `php artisan test tests/Feature/Factories tests/Feature/Seeders` | **70 passed, 531 assertions** |
| Full regression | `php artisan test` | **289 passed, 1576 assertions, 0 failed** |

Test files:

| File | Coverage |
|---|---|
| `tests/Feature/Factories/ModelFactoriesTest.php` | every default factory persists; enum states; explicit parents; money coherence; paid payment does not fulfill an order; no mail/queue side effects |
| `tests/Feature/Seeders/DevelopmentSeederTest.php` | first-run counts, identities, paid connectivity, non-paid isolation, historical snapshot, multi-publisher, cart, retry, notification honesty, library, reviews, content, rerun, preservation, explicit credential reset, identity collision, finance lifecycle |
| `tests/Feature/Seeders/DevelopmentSeederSafetyTest.php` | test DB accepted; production/staging refused; nested seeder refused; non-allow-listed database refused; allow-list accepted; remote host refused; non-MySQL refused; `DB_URL` refused; missing/short password refused; default `DatabaseSeeder` creates nothing |
| `tests/Feature/Seeders/CommerceDatasetTest.php` | payment amount = order total; one successful attempt; status alignment; retry history; cross-buyer separation |
| `tests/Feature/Seeders/LibraryDatasetTest.php` | entitlement source paid item; no entitlement for unpaid; empty library; progress/bookmark ownership; no unauthorized revoked state |
| `tests/Feature/Seeders/FinanceDatasetTest.php` | one earning per paid item; reserved ↔ open withdrawals; completed ↔ withdrawn; balance non-negative; publisher isolation; all five withdrawal states |
| `tests/Feature/Seeders/PicScenarioTest.php` | password hashes; real login for buyer/admin/publisher; pending redirect; inactive/suspended denial; order/publisher/entitlement/finance isolation; moderation capability; role coverage |

## 4. Runtime verification on the disposable test database

Direct run:

```bash
APP_ENV=testing DB_DATABASE=ikapi_marketplace_test \
DEVELOPMENT_SEED_PASSWORD=<local-only> \
php artisan db:seed --class=DevelopmentSeeder --no-interaction
```

Persisted rows matched the expected dataset: 13 users, 6 publisher profiles, 4 bank accounts, 4 categories, 16 books, 3 carts, 3 cart items, 10 orders, 11 order items, 12 payments, 1 notification, 6 entitlements, 4 progress rows, 3 bookmarks, 5 reviews, 1 reply, 2 reports, 6 earnings, 5 withdrawals, 13 withdrawal histories, 5 verifications, 7 audit logs, 5 events, 4 news articles.

## 5. Runtime verification on the local development database

Verified target: `ikapi_marketplace` at `127.0.0.1`, empty before B8. Explicit opt-in:

```bash
DEVELOPMENT_SEED_ALLOWED_DATABASES=ikapi_marketplace \
DEVELOPMENT_SEED_PASSWORD=<local-only> \
php artisan db:seed --class=DevelopmentSeeder --no-interaction
```

| Run | Result | Duration |
|---|---|---|
| First run | all tables created, counts above | 1.70 s |
| Second run | identical counts, no duplicates, no errors | 0.78 s |

Read-only SQL reconciliation on the development database:

| Check | Value |
|---|---|
| Σ paid order item subtotal | 326.000 |
| Σ paid order total | 326.000 |
| Σ net earnings | 326.000 |
| Σ reserved earnings | 174.000 |
| Σ open withdrawal amounts | 174.000 |
| Σ withdrawn earnings | 45.000 |
| Σ completed withdrawal amounts | 45.000 |

Order statuses: 3 awaiting_payment, 5 paid, 1 cancelled, 1 expired. Payment statuses: 2 pending, 5 paid, 2 failed, 2 expired, 1 cancelled. Earnings: 2 available, 3 reserved, 1 withdrawn. Withdrawals: 1 requested, 1 under_review, 1 approved, 1 rejected, 1 completed.

## 6. Authentication verification

| Case | Result |
|---|---|
| Buyer A login via `POST /masuk` | authenticated, redirect `/akun/perpustakaan` |
| Publisher A login | authenticated, redirect `/penerbit` |
| Pending publisher login | authenticated, redirect `/status-pendaftaran-penerbit` |
| Administrator via `portal=admin` | authenticated, redirect `/admin` |
| Inactive buyer | denied, session errors, guest |
| Suspended buyer | denied, session errors, guest |
| Passwords | Laravel hash in every row; plaintext absent |
| Login bypass | none added |

## 7. Authorization verification

| Check | Result |
|---|---|
| Buyer A cannot view Buyer B order | passed (`OrderPolicy`) |
| Publisher A cannot update Publisher B book | passed (`BookPolicy`) |
| Pending publisher cannot create book / access portal | passed |
| Buyer without entitlement cannot `readBook` | passed (shared gate) |
| Publisher A cannot view Publisher B earning/withdrawal | passed |
| Administrator can moderate; buyer cannot | passed |
| Reader HTTP page | still fixture-rendered; B8 validates the authorization contract, not the B9 migration |

## 8. Known limitations / not executed

| Item | Status |
|---|---|
| Browser QA, screenshots, visual regression | not executed (out of B8 scope) |
| Midtrans sandbox, real payment, webhook | not executed (out of scope) |
| Payout / bank transfer | not executed (out of scope) |
| Full checkout or feature CRUD E2E | not executed (features not implemented) |
| Load testing / production deployment | not executed |
| Protected e-book delivery | not implemented; `file_path`/`preview_path` are null |
| Community dataset | blocked: schema/tables absent |
| Revoked entitlement, refund | blocked: D-17 unapproved |
| Platform fee, withdrawal minimum, availability timing | blocked: D-12/D-13/D-18 unapproved |
| MySQL runtime | verified on MySQL 8.4.3, not SQLite |
