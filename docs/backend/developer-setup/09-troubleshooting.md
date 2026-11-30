# B10 / 09 — Troubleshooting

Format: **Problem / Typical error / Possible causes / Verify / Safe resolution / Do not / Contact coordinator if**.

## 1. PHP not recognized

- **Error:** `php : The term 'php' is not recognized`.
- **Causes:** PHP not installed, not on PATH, or only installed inside XAMPP/Laragon.
- **Verify:** open a new terminal, run `php -v`; find `php.exe` in the tool folder.
- **Fix:** add the PHP folder to PATH, or pass `-PhpPath "C:\...\php.exe"` to the scripts. Use `$env:PATH = "C:\...\php;" + $env:PATH` for the current terminal only.
- **Do not:** install a second random PHP build or edit system PATH permanently without approval.
- **Contact:** version still wrong after pointing to the correct `php.exe`.

## 2. PHP version incompatible

- **Error:** Composer requires `php ^8.4`; app fails to boot.
- **Verify:** `php -v`, `composer check-platform-reqs`.
- **Fix:** use PHP 8.4 (the verified version is 8.4.27). Multiple PHP installs: ensure Composer uses the same binary (`composer --version` shows the PHP path).
- **Do not:** use `--ignore-platform-reqs` or downgrade the Laravel requirement.
- **Contact:** the required version conflicts with the project constraint.

## 3. Missing PHP extension

- **Error:** `could not find driver` (MySQL) or Composer extension error.
- **Verify:** `php -m`; checker reports the missing list.
- **Fix:** enable `extension=pdo_mysql` (and the missing extension) in the PHP CLI `php.ini`, restart the terminal.
- **Do not:** edit `composer.json` to hide the requirement.
- **Contact:** extension cannot be enabled on the managed machine.

## 4. Composer not recognized / fails

- **Error:** `composer : not recognized`, or Composer runs with a different PHP.
- **Verify:** `composer --version`, `php -v`, `composer diagnose`.
- **Fix:** install Composer 2 or pass `-ComposerPath "C:\...\composer.phar"` together with `-PhpPath`.
- **Do not:** run `composer update` or delete `composer.lock`.
- **Contact:** private package/network/proxy blocks dependency download.

## 5. npm/Node problems

- **Error:** `node not recognized`, `npm.ps1 cannot be loaded`, Vite not found.
- **Verify:** `node --version`, `npm --version`, `npm.cmd --version`.
- **Fix:** install Node 20/22 LTS, add it to PATH, or pass `-NodePath`/`-NpmPath` (use `npm.cmd`). Execution policy blocks `.ps1`: use `npm.cmd` or the process-scoped `-ExecutionPolicy Bypass` command.
- **Do not:** delete `package-lock.json` or run `npm audit fix --force`.
- **Contact:** build fails with a genuine module/version error.

## 6. `.env` missing or APP_KEY empty

- **Verify:** checker reports “Environment file not initialized” / “APP_KEY is empty”.
- **Fix:** `Copy-Item .env.example .env`; fill DB values; `php artisan key:generate` (only when `APP_KEY` is empty).
- **Do not:** regenerate an APP_KEY that is already valid; it breaks encrypted data/sessions.
- **Contact:** existing encrypted bank/session data must be preserved but the key was lost.

## 7. Database connection refused / unknown database

- **Error:** `SQLSTATE[HY000] [2002] Connection refused`, `Unknown database 'ikapi_marketplace'`.
- **Causes:** MySQL not running, wrong port/host, database not created, wrong credentials.
- **Verify:** `php artisan db:show`, `php artisan migrate:status`; create the DB with the SQL in `05-mysql-and-testing-database.md`.
- **Fix:** start MySQL, create `ikapi_marketplace`, correct `.env`; run `php artisan config:clear` if cached.
- **Do not:** switch to SQLite or run `migrate:fresh`.
- **Contact:** server version/MariaDB incompatibility or access denied for a managed account.

## 8. Migration failure

- **Verify:** note the failing migration and exception; check `php artisan migrate:status`.
- **Fix:** correct the actual cause (connection, conflicting schema created manually, interrupted DDL). Do not reset a shared/dev database by default.
- **Do not:** `migrate:fresh` / `db:wipe` as a universal fix.
- **Contact:** schema drift or a migration defect.

## 9. Development seeder rejected

- **Error:** `Refusing to seed development data...` or `DEVELOPMENT_SEED_PASSWORD`.
- **Verify:** `APP_ENV=local`, local DB, `DEVELOPMENT_SEED_PASSWORD` (12+), `DEVELOPMENT_SEED_ALLOWED_DATABASES=ikapi_marketplace`.
- **Fix:** complete `.env`, rerun `php artisan db:seed --class=DevelopmentSeeder`.
- **Do not:** disable the guard or seed production/shared staging.
- **Contact:** identity/ownership conflict message names an existing record.

## 10. Authentication issues

- **Account not found / wrong password:** use actual `@example.test` accounts and your local `DEVELOPMENT_SEED_PASSWORD`.
- **Inactive/suspended:** these accounts must be denied; use `buyer.a@example.test`.
- **Pending publisher:** portal redirects to status page by design; use `publisher.a@example.test`.
- **CSRF/session expired:** reload, ensure cookies are allowed, clear only the site's session cookies; do not disable CSRF.
- **Stale demo identity:** ensure you logged in through `/masuk`; real identity comes from the session, not localStorage.
- **Do not:** remove middleware/authorization to make login easier.

## 11. Vite manifest / frontend assets

- **Error:** `Vite manifest not found`.
- **Fix:** `npm run build` or run `npm run dev`; ensure `public/build` exists after build.
- **Do not:** commit `public/build`; it is gitignored.
- **Contact:** build fails after a clean `npm ci`.

## 12. PowerShell script blocked

- **Error:** “running scripts is disabled on this system”.
- **Fix:** run with `powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\...` (process-scoped), or use manual setup.
- **Do not:** permanently set `Unrestricted` or require admin rights.

## 13. Git problems

- **Wrong branch:** `git branch --show-current`; switch only after saving work (`git status`).
- **Branch not found:** `git fetch origin`; verify with `git branch -a`. There is no `develop` branch currently.
- **Uncommitted changes:** commit/back up before switching/merging; never `reset --hard`.
- **Merge conflict:** resolve manually per `08-git-onboarding-and-synchronization.md`; do not force push.
- **Contact:** foundation conflict in shared files (routes/layouts/app.js/controllers).
