# B12 / 10 — Automated Test Report

## 1. Test framework and environment

- Framework: Pest 5 on PHPUnit, Laravel 13.42.0, PHP 8.4.27.
- Command: `php artisan test` (full `Unit` + `Feature` suites).
- Database: forced disposable MySQL `ikapi_marketplace_test` via `phpunit.xml`; `RefreshDatabase` per database test.
- External services: none (mail array, queue sync, cache array, sessions array, no Midtrans).
- Coverage tooling: not configured; results are behavioural coverage by suite, not a coverage percentage.

## 2. Baseline run (before B12 corrections)

Command: `php artisan test`
Result: **320 passed, 0 failed, 0 skipped, 1826 assertions, 136 s**.

## 3. Final run (after B12 corrections)

Command: `php artisan test`
Result: **320 passed, 0 failed, 0 skipped, 1826 assertions, 108 s**.

The final run covers the full suite after the Pint corrections and script fixes; it is the authoritative B12 result.

## 4. Suites executed

| Suite group | Files | Behaviour verified | Result |
|---|---|---|---|
| Auth | 4 | login, security, throttling, logout | PASS |
| Authorization | 8 | roles, route protection, eligibility, buyer/publisher ownership, entitlements | PASS |
| Database | 4 + fixtures | schema structure, referential integrity, commerce/financial constraints | PASS |
| Models | 7 | identity, catalog, commerce, library, finance, content, schema parity | PASS |
| Factories | 1 | all 25 factories persist default records | PASS |
| Seeders | 6 | safety guard, full dataset, commerce/library/finance/PIC scenarios | PASS |
| Transition | 5 | route compatibility, controller rendering, layouts, JS separation, demo isolation | PASS |
| Unit enums | 1 | enum backing values and labels | PASS |
| Example smoke | 2 | application boot/render | PASS |

## 5. Static and build checks

| Check | Command | Result |
|---|---|---|
| PHP syntax / style | `php vendor/bin/pint --test` | PASS (after fixing 31 files; see 09/F-02) |
| Static analysis | `php artisan` ecosystem PHPStan (`vendor/bin/phpstan analyse`) | PASS, 0 errors |
| Composer validation | `composer validate --no-check-publish` | PASS |
| Blade compilation | `php artisan view:cache` | PASS (all 82 views) |
| Frontend build | `node node_modules/vite/bin/vite.js build` | PASS (`✓ built in 1.44s`) |
| Route inventory | `php artisan route:list --json` | 55 routes, 0 duplicate names |
| Environment checker | `scripts/check-environment.ps1` | PASS, exit 0 (after fixes) |
| Composer key guard | inline `key:generate` guard | existing key preserved |

## 6. Database validation commands run

- `php artisan migrate:fresh --force` on `ikapi_marketplace_test` — PASS.
- `php artisan migrate --force` (existing state) — `Nothing to migrate.`
- `php artisan migrate:rollback --force` — PASS; `migrate --force` restored all tables.
- `php artisan db:seed --class=DevelopmentSeeder --force` — first run and rerun PASS; rerun produced no duplicates and preserved unrelated data.
- Seeder safety refusals for production environment and non-allow-listed database — PASS.

## 7. Exclusions and honesty notes

- No tests were skipped, deleted or weakened to obtain these results.
- No browser automation, screenshot comparison or visual regression tooling is part of this phase.
- No Midtrans/payout external calls were made.
- Test counts are actual output from the commands above; no coverage percentage is claimed.
