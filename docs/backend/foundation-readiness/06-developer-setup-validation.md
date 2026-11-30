# B12 / 06 — Developer Setup Validation

## 1. Environment checker

`scripts/check-environment.ps1` executed on Windows with explicit tool paths and exited **0** with all checks passing: repository root, Git, PHP 8.4.27, required extensions, Composer 2.9.2, Node v24.20.0, npm 12.0.2, both lockfiles, installed `vendor/` and `node_modules/`, `.env`, `APP_KEY`, database target, Laravel bootstrap, database reachability, no pending migrations, and the forced `_test` testing database.

Two defects were found and fixed during this validation (see 09): Composer could not run when PHP was only passed via `-PhpPath`, and an empty database was reported as unreachable.

## 2. Fresh initialization (isolated workspace)

A separate workspace (`ikapi-b12-fresh`) was created from the current foundation source, excluding `.git`, `vendor`, `node_modules`, `public/build` and `.env`, with a new disposable database `ikapi_marketplace_fresh`. `scripts/setup-local.ps1 -WithDevelopmentData` then ran end to end and exited **0**:

| Step | Result |
|---|---|
| Environment checker | PASS |
| `.env` initialization | PASS (existing file preserved) |
| Locked PHP dependencies (`composer install`) | PASS |
| `APP_KEY` initialization | PASS |
| Database target approval | PASS (`mysql@127.0.0.1/ikapi_marketplace_fresh`) |
| Database connection | PASS |
| Pending migrations only (`migrate`, no reset) | PASS |
| Explicit development seeding | PASS |
| Frontend dependencies (`npm ci` from lockfile) | PASS |
| Frontend build | PASS |
| Application bootstrap (`artisan --version`, `artisan about`) | PASS |

Post-setup verification of the fresh installation: 13 users, 16 books, 10 orders, 6 entitlements, 55 routes, `public/build/manifest.json` present, `APP_KEY` written to `.env`.

Notable environment caveat: a stray OS/user-level `APP_KEY` or `DB_DATABASE` variable shadows `.env` (Laravel loads real environment variables immutably). Validation was run with a clean environment. This is machine configuration, not a repository defect; see limitations.

## 3. Existing installation (rerun)

Running setup again on the completed workspace exited **0** and reported: existing `.env` preserved, existing `APP_KEY` preserved, `vendor/` and `node_modules/` reused, migrations applied with no reset, development dataset seeded, assets rebuilt.

Preservation evidence:

- `.env` was not modified by the script.
- User count stayed at 13 (no duplicate development accounts).
- A custom password hash was written for `buyer.a@example.test`; a seeder rerun left it byte-identical, proving passwords are not reset by default.

## 4. Failure handling

| Scenario | Observed behaviour |
|---|---|
| Seeder on a non-allow-listed database | `RuntimeException: Refusing to seed development data into database [ikapi_marketplace_fresh]...` before any write |
| Seeder with `APP_ENV=production` | `RuntimeException: Refusing to seed development data in environment [production]. Allowed: local, testing.` |
| Setup pointed at the disposable `_test` database | Checker reports `[FAIL] DB_DATABASE 'ikapi_marketplace_test' looks like the disposable testing database.` and setup stops before dependencies or migrations |
| Empty database | Setup proceeds (fixed defect F-05) and applies all migrations |
| Invalid `key:generate` flag | Fixed defect F-03; setup now generates a key only when `APP_KEY` is empty |

No installed software, normal development database or shared database was modified during failure testing.

## 5. Windows compatibility

- Operating system: Windows 10.0.26200.
- Shell: Windows PowerShell (5.1-compatible syntax used by the scripts; no PowerShell 7-only features required). Both scripts parsed and executed.
- Checker: executed successfully with `-PhpPath`, `-ComposerPath`, `-NodePath`, `-NpmPath`, `-MySqlPath`.
- Fresh setup: executed successfully with the same explicit paths.
- Rerun: executed successfully.
- PowerShell 7 was not separately exercised.

## 6. Setup independence

Setup does not require Docker, Laravel Breeze, Midtrans credentials, production accounts, external payout services or shared developer credentials. MySQL is provided by the local environment; the manual workflow in `docs/backend/developer-setup/03-manual-setup.md` remains available.

## 7. Limitations

- Fresh setup was validated on one Windows machine with Laragon-provided PHP/MySQL; a clean VM without preinstalled toolchains was not available.
- PowerShell 7 compatibility was not independently tested.
- A stray OS-level `APP_KEY`/`DB_*` variable will shadow `.env`; developers should not export these globally.
