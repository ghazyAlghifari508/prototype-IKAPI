# B12 / 09 — Findings and Corrections

Four confirmed foundation defects were found and fixed during B12. No critical or high release-blocking defect remains in the validated coverage.

## F-01 — Environment checker failed Composer when PHP was only passed via `-PhpPath`

- Component: `scripts/check-environment.ps1`
- Classification: Confirmed foundation defect (developer setup)
- Severity: Medium — Windows onboarding fails on a machine where PHP is not globally on `PATH`, even though the checker documents `-PhpPath` as the supported fallback.
- Affected PICs: all (setup prerequisite).

Observed behaviour: `powershell -File scripts/check-environment.ps1 -PhpPath 'C:\...\php.exe' ...` reported `[FAIL] Composer could not run (it may need PHP on PATH).` and exited 2.
Expected behaviour: the explicit `-PhpPath` should make Composer runnable for the duration of the check.
Evidence: checker output above; `composer.bat` resolves `php` through `PATH`; `scripts/setup-local.ps1` already prepends the resolved PHP directory but only after the checker step.
Root cause: the checker resolved PHP but did not make its directory available to wrapper commands such as `composer.bat`.
Resolution: prepend the resolved PHP directory (and, symmetrically, the resolved Node directory for npm) to the process `PATH` before invoking those tools. No system PATH is modified.
Files changed: `scripts/check-environment.ps1` (+17 lines).
Retest: checker exited 0 with `[PASS] Composer version is compatible: 2.9.2` and all other checks passing.
Final status: **FIXED AND VERIFIED.**

## F-02 — PHP formatting gate failed on 31 foundation files

- Component: migrations, database tests, `tests/TestCase.php`
- Classification: Confirmed foundation defect (CI/quality gate)
- Severity: Low — no runtime impact, but the repository's own `composer lint:check` / `ci:check` failed.
- Affected PICs: all (shared foundation CI).

Observed behaviour: `php vendor/bin/pint --test` exited 1 for 31 files: 25 migrations (`class_definition`, `braces_position`, `no_unused_imports`), 5 database tests and `tests/TestCase.php` (whitespace/quote style).
Expected behaviour: the committed `lint:check` script passes on the shared foundation.
Evidence: Pint JSON output listing the files; afterwards `{"tool":"pint","result":"passed"}`.
Root cause: formatting drift accumulated across B4–B8.
Resolution: ran the repository's configured Pint formatter; the resulting diffs are limited to unused-import removal, brace/class formatting and single-quote normalization. No schema, SQL or behaviour changed.
Files changed: 31 files, small diffs (`database/migrations/*`, `tests/Feature/Database/*`, `tests/TestCase.php`).
Retest: `php vendor/bin/pint --test` passes; migration fresh/rollback cycle and the full test suite were rerun (see 10).
Final status: **FIXED AND VERIFIED.**

## F-03 — Fresh setup failed on the unsupported `key:generate --skip-if-set` flag

- Component: `scripts/setup-local.ps1`, `composer.json`, B10 setup documentation
- Classification: Confirmed foundation defect (developer setup)
- Severity: High — every fresh local setup that reaches key generation aborts, so the intended Windows onboarding workflow cannot complete.
- Affected PICs: all (setup prerequisite).

Observed behaviour: the fresh isolated setup stopped with `The "--skip-if-set" option does not exist.` and exit 1.
Expected behaviour: setup generates an APP_KEY when empty and preserves it otherwise.
Evidence: `php artisan key:generate --help` lists only `--show` and `--force`; the fresh setup log ends in `[FAIL] Generate APP_KEY failed (exit code 1)`.
Root cause: the flag came from an earlier Laravel version and is not valid in Laravel 13; the script already checks that APP_KEY is empty before invoking the command.
Resolution: removed the invalid flag from the setup script, B10 docs and historical audit reference. In `composer.json`, replaced the invalid flag with a small guard that runs `key:generate` only when `.env` has an empty `APP_KEY`, preserving the original no-overwrite intent. Checker guidance updated.
Files changed: `composer.json`, `scripts/setup-local.ps1`, `scripts/check-environment.ps1`, `docs/backend/developer-setup/{03-manual-setup,09-troubleshooting,B10-HANDOFF}.md`, `docs/backend/audit/14-development-readiness.md`.
Retest: `composer.json` parses and `composer validate` passes; the composer guard left an existing key unchanged; fresh setup rerun completed (see 06).
Final status: **FIXED AND VERIFIED.**

## F-05 — Setup/checker treated a brand-new empty database as unreachable

- Component: `scripts/setup-local.ps1`, `scripts/check-environment.ps1`
- Classification: Confirmed foundation defect (developer setup)
- Severity: High — a developer creating an empty database (the documented workflow) cannot run the setup.
- Affected PICs: all (setup prerequisite).

Observed behaviour: on a freshly created `ikapi_marketplace_fresh` database, setup aborted with `[FAIL] Database connection/migration status failed.` and the checker exited 3.
Expected behaviour: an empty database is a valid fresh-setup target; migrations should run.
Evidence: `php artisan migrate:status` prints `ERROR Migration table not found.` and exits 1 on an empty database, while `php artisan db:show` exits 0 and reports the same database.
Root cause: both scripts used `migrate:status` as the connectivity probe; that command requires the migrations table that fresh setup is supposed to create.
Resolution: use `db:show` for connectivity, then treat `migrate:status` failure with `Migration table not found` as the expected "no migrations yet" warning instead of a fatal error. Setup now proceeds to `migrate` on an empty database.
Files changed: `scripts/setup-local.ps1`, `scripts/check-environment.ps1`.
Retest: fresh setup on an empty database applied all migrations; checker reports the empty state as a warning (see 06).
Final status: **FIXED AND VERIFIED.**

## F-04 — Working-tree CRLF noise on migration files

- Classification: Informational
- Observation: before B12, 25 migrations appeared modified in `git status` although `git diff` and blob hashes were identical under `.gitattributes` (`* text=auto eol=lf`).
- Resolution: Pint's rewrite normalized these files; the noise disappeared. No content change was committed by B12.
- Final status: **RESOLVED / NON-BLOCKING.**

## Not classified as foundation defects

| Item | Classification | Impact |
|---|---|---|
| `develop` branch absent (local and remote) | Distribution prerequisite | Coordinator must create/approve the integration branch before distribution; documented in 11 |
| UC-41 owner ambiguity (summary vs B1/Lydia scope) | Requirement gap | Blocks only UC-41 implementation; documented since B11; coordinator decision required |
| UC-45 uploader conflict, missing UC-46 definition | Requirement gap | Affected PICs can start other UCs |
| Community/chatbot/monitoring have no official owner | Unassigned feature | Not part of the 46 official UC |
| D-09/D-11/D-12/D-13/D-14/D-17/D-18 | Approved open decisions | Expected feature-level decisions, not foundation defects |
| Midtrans integration, checkout, cart CRUD, reader delivery, invoice PDF, moderation actions | Expected PIC work | Foundation intentionally does not implement them |
| No policies for BuyerProfile/CartItem/PaymentNotification/WithdrawalStatusHistory | By design | Access governed through parent resources; verified by ownership suites |
| Browser visual verification absent | Out of B12 scope | Final project-level validation remains |

## Optional backlog (no distribution impact)

- Clarify the word "future" for `routes/web/checkout-payment.php` in `02-file-ownership-matrix.md` (currently read as planned; path does not exist yet).
- Consider PowerShell 7 coverage in addition to Windows PowerShell 5.1.
- Re-run setup validation on a clean Windows VM without any preinstalled Laragon components.

No additional foundation phase is required for these items.
