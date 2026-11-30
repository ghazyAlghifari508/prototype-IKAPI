# B10 / 10 — Setup Validation Report

Runtime: Windows PowerShell **5.1.26100**, PHP 8.4.27, Laravel 13.42.0, Composer 2.10.3, Node 22.23.4, npm 10.9.9, MySQL 8.4.3, Git 2.52.

PowerShell 7 (`pwsh`) is not installed; Linux/macOS automation was not provided or tested.

## 1. Script syntax

| Script | Method | Result |
|---|---|---|
| `scripts/check-environment.ps1` | `[Parser]::ParseFile` on Windows PowerShell 5.1 | PASS |
| `scripts/setup-local.ps1` | `[Parser]::ParseFile` on Windows PowerShell 5.1 | PASS |

## 2. Environment checker scenarios

| Scenario | Command/method | Result |
|---|---|---|
| Full ready environment | checker with explicit `-PhpPath/-ComposerPath/-NodePath/-NpmPath/-MySqlPath` | exit **0**, all PASS |
| PHP unavailable | `-PhpPath php_does_not_exist_sim` | exit **2**, FAIL + remediation |
| PHP/node/mysql not on PATH | default invocation | FAIL with explicit-path guidance (verified environment state) |
| Unsafe development DB (`ikapi_marketplace_test` in a temp env file) | `-EnvFile` temp copy | exit **3**, FAIL “looks like the disposable testing database” |
| Production environment (temp env file) | `-EnvFile` `APP_ENV=production` | exit **3**, FAIL |
| Fresh clone (no vendor/.env) | not executed end-to-end | **NOT EXECUTED** — checker code skips app/DB checks by design; isolated clone not created |
| Checker mutation | source review + read-only commands only | PASS: no writes, no DB mutation |

## 3. Setup script scenarios

| Scenario | Method | Result |
|---|---|---|
| Existing installation rerun | `setup-local.ps1` with explicit tool paths, no seeding | exit **0**, all steps PASS/SKIP |
| Existing `.env` preserved | SHA-256 before/after | unchanged |
| Existing APP_KEY preserved | presence/prefix before/after | unchanged |
| Existing development data preserved | user/order/book counts before/after | 13 / 10 / 16 unchanged |
| Pending migrations | rerun output | `Nothing to migrate` |
| Lockfiles unchanged | SHA-256 `composer.lock` + `package-lock.json` | unchanged |
| Frontend build | `npm run build` via setup | PASS (Vite build) |
| Failure propagation | first run before PATH fix: npm could not find `node` | setup stopped at build with FAIL, exit 1 |
| Missing seeding credential | `-WithDevelopmentData` without `DEVELOPMENT_SEED_PASSWORD` | stopped before seeding with clear instruction, exit 1 |
| Unsafe DB target | checker/shared safety rules; direct setup test requires editing `.env` (not done) | shared logic verified by checker scenarios; setup uses the same rules |
| Rerun duplication | DB counts + lock hashes | no duplicates/changes |

## 4. Application verification

| Check | Command | Result |
|---|---|---|
| Composer config | `composer validate --no-check-publish` | valid |
| Laravel bootstrap | `php artisan --version` | 13.42.0 |
| Application environment summary | `php artisan about --only=environment` | OK |
| Migrations | `php artisan migrate:status` | reachable, no pending |
| Route registration | B9 route tests (route parity) | passed in B9; no route changes in B10 |
| Blade compile | B9 `view:cache` + setup bootstrap | passed previously; no Blade changes in B10 |

## 5. Relevant automated regressions

| Suite | Result |
|---|---|
| `php artisan test tests/Feature/Auth` | **34 passed, 163 assertions** |
| `php artisan test tests/Feature/Seeders` | **61 passed, 443 assertions** |

B10 changed no application PHP/Blade/JS; the full B4–B9 suite was already green at the end of B9 (320 tests / 1826 assertions). Full final foundation QA remains B12.

## 6. Documentation checks

- 11 setup files + README checked for local `docs/...md` links: 0 missing.
- Commands were verified against actual repository scripts/artisan/npm.
- No real credential, APP_KEY, password hash or `.env` content appears in docs/scripts.
- Docker requirement: none.
- Stale README claims removed (“frontend-only”, Node 24, Alpine/Axios setup, “migrations not needed”).

## 7. Not executed / limitations

- Fresh-clone end-to-end setup (isolated workspace + nested composer/npm installs) — **NOT EXECUTED**.
- PowerShell 7 — **NOT AVAILABLE/NOT EXECUTED**.
- Linux/macOS automation — **NOT APPLICABLE/NOT EXECUTED**.
- MySQL alternatives/MariaDB — **NOT EXECUTED**; MariaDB unsupported.
- Setup unsafe-target refusal directly in setup — **NOT EXECUTED** (would require editing `.env`); checker + shared logic verified.
- Browser QA — out of scope.
