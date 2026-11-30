# B10 HANDOFF — Developer Experience & Local Setup → B11

## A. Phase summary

B10 menyediakan executable onboarding untuk existing Laravel repository:

- read-only environment checker (`scripts/check-environment.ps1`);
- safe setup script (`scripts/setup-local.ps1`) dengan guard database/tool/lockfile;
- README dan 10 dokumen setup + checklist onboarding;
- validasi pada Windows PowerShell 5.1: syntax, checker, failure exit codes, unsafe-target refusal, existing-installation rerun, build, rerun preservation.

Tidak ada perubahan schema, model, auth, authz, controller, frontend, prototype, atau dependency version. Tidak ada Docker, tidak ada instalasi system-level, tidak ada Git distribution.

## B. Repository state

| Item | Kondisi |
|---|---|
| Branch | `feature/backend-foundation` |
| Starting commit | `bc5db0ee1ed0acf42eb28ce5a3525e145d65b94a` |
| Existing Composer scripts | retained (`setup`, `dev`, `test`, lint/static scripts); not changed |
| New scripts | `scripts/check-environment.ps1`, `scripts/setup-local.ps1` |
| Env templates | `.env.example` comments added; no new secret/env consumer |
| README | rewritten to actual Blade/backend-foundation state |
| Tests | no new test files; targeted Auth + Seeder safety regressions run |
| Docs | `docs/backend/developer-setup/*` (11 + this handoff) |
| Lockfiles | unchanged (hash verified) |
| Commit/push | none |

## C. Canonical runtime requirements

| Component | Actual requirement | Verified |
|---|---|---|
| PHP | 8.4+ (`composer.json`) | 8.4.27 |
| PHP extensions | pdo, pdo_mysql, openssl, mbstring, ctype, fileinfo, tokenizer, xml, dom, filter, hash, iconv, json, libxml, session, pcre | all enabled |
| Laravel | 13.42.0 | yes |
| Composer | 2.x | 2.10.3 |
| Node.js | 18+ (20/22 LTS recommended) | 22.23.4 |
| npm | bundled | 10.9.9 |
| MySQL | 8.x (tested 8.4.3) | 8.4.3 |
| PowerShell | 5.1+ | 5.1.26100 verified; PowerShell 7 not tested |
| Git | 2.x | 2.52 |

Windows is the only verified OS. MariaDB is not approved.

## D. Exact setup commands

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\check-environment.ps1
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\setup-local.ps1
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\setup-local.ps1 -WithDevelopmentData
composer install
npm ci
php artisan key:generate   # only when APP_KEY is empty
php artisan migrate
php artisan db:seed --class=DevelopmentSeeder
php artisan serve
npm run dev
npm run build
php artisan test
```

Explicit tool paths when not on PATH:

```powershell
.\scripts\check-environment.ps1 -PhpPath "C:\...\php.exe" -ComposerPath "C:\...\composer.phar" -NodePath "C:\...\node.exe" -NpmPath "C:\...\npm.cmd"
```

## E. Configuration reference

Required local: `APP_ENV=local`, `APP_KEY` (generated), `APP_URL`, `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=ikapi_marketplace`, `DB_USERNAME`, `DB_PASSWORD`, `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION`, `MAIL_MAILER`.

Seeding-only: `DEVELOPMENT_SEED_PASSWORD` (local, 12+), `DEVELOPMENT_SEED_ALLOWED_DATABASES=ikapi_marketplace`, optional reset/reference-time vars.

Preview-only: `FRONTEND_DEMO_PREVIEW` (empty = environment default; production hard-off).

Testing is forced by `phpunit.xml`: `APP_ENV=testing`, `DB_DATABASE=ikapi_marketplace_test`, array cache/session, sync queue, array mail. `tests/TestCase.php` enforces `_test` + local host.

Midtrans credentials are not required.

## F. Team onboarding workflow

- **Fresh clone:** checker → create DB → setup → optional `-WithDevelopmentData` → serve/Vite.
- **Existing clone:** `git status`/branch check → checker → setup (preserves `.env`/APP_KEY/data) → migrate pending only.
- **No prerequisites:** checker lists missing tools/actions; install manually (no auto-install); rerun.
- **Existing local DB:** setup verifies target/connection; no reset; pending migrations only.
- **After foundation updates:** sync branch per docs 08, `composer install`, `npm ci`, `php artisan migrate`, checker; no DB deletion.
- **Setup failure:** read failing step, troubleshooting, diagnostic report (redacted); do not use destructive resets.

## G. Instructions for B11

Use B10 as the single onboarding source: `docs/backend/developer-setup/02-windows-local-setup.md`, `04-environment-configuration.md`, `05-mysql-and-testing-database.md`, `06-development-accounts-and-seeding.md`, `08-git-onboarding-and-synchronization.md`, `09-troubleshooting.md`, `ONBOARDING-CHECKLIST.md`.

B11 must reference actual script paths/commands, actual branches (no `develop` yet), B9 domain entry points, B8 scenario catalog, B6/B7 auth/authz usage, shared-file rules, database/Git safety, demo transition, troubleshooting. Do not create eight independent setup procedures.

## H. Instructions for B12

Validate: fresh installation (isolated workspace), existing installation rerun, migrations, seeder safety, checker scenarios, setup failure propagation, test DB isolation, auth/authz regressions, route compatibility, frontend build, shared contracts, all-PIC readiness, remaining blockers. Full B4–B9 regression remains B12's final QA; B10 ran targeted setup-related regressions only.

## I. Distribution readiness

- Setup infrastructure executable: yes (Windows PowerShell 5.1).
- Prerequisites verifiable: yes (checker, exit 2/3).
- Local database setup: documented/manual; safe automatic creation intentionally not implemented.
- Development accounts initializable: yes (guarded B8 seeder + local password).
- Remaining blockers: none for setup; community/feature work remains PIC scope.
- Foundation was **not** distributed in B10.

## J. Runtime limitations

- PowerShell 7 not installed/not tested; Linux/macOS automation not provided.
- Fresh-clone initialization not executed end-to-end in an isolated workspace (B10 validated existing-installation rerun + checker early stages; B12 should do fresh clone).
- MySQL verified only on 8.4.3; MariaDB unsupported.
- PHP/node/mysql were not on PATH on the validated machine; explicit path parameters are required there.
- No browser QA/visual verification.
- `composer test` repo-wide Pint remains non-green due to pre-existing baseline files; scoped Pint used.

## K. Readiness status

**`READY FOR B11 WITH NON-BLOCKING OPEN QUESTIONS`**

All canonical setup artifacts exist and executable paths were validated on the available Windows/PowerShell 5.1 runtime. Open questions are validation-scope items for B12 (fresh clone, PowerShell 7), not onboarding blockers. B11 was not started.
