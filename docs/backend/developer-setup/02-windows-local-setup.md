# B10 / 02 — Windows Local Setup

Recommended path. All commands run from the repository root (the folder containing `composer.json` and `artisan`; the path may contain spaces).

## 1. Check prerequisites (read-only)

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\check-environment.ps1
```

If PHP/Composer/Node/MySQL are not on PATH:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\check-environment.ps1 `
  -PhpPath "C:\path\to\php.exe" `
  -ComposerPath "C:\path\to\composer.phar" `
  -NodePath "C:\path\to\node.exe" `
  -NpmPath "C:\path\to\npm.cmd"
```

Exit codes: `0` ready, `2` prerequisite missing, `3` configuration/database invalid. The checker never modifies files, data or system settings.

## 2. Create the development database (once)

Use MySQL client/Workbench/phpMyAdmin:

```sql
CREATE DATABASE IF NOT EXISTS ikapi_marketplace
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
```

Keep `ikapi_marketplace_test` for automated tests; `phpunit.xml` forces it and tests may reset it.

## 3. Configure `.env`

If `.env` does not exist, the setup script copies `.env.example`. Otherwise it preserves the file. Set at least:

```dotenv
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ikapi_marketplace
DB_USERNAME=<your local MySQL user>
DB_PASSWORD=<your local MySQL password>
```

Do not use a production database. Do not share `.env` or paste its contents into AI tools/issues.

## 4. Run setup

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\setup-local.ps1
```

With explicit tool paths (verified environment example):

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\setup-local.ps1 `
  -PhpPath "C:\laragon\bin\php\php-8.4.27-Win32-vs17-x64\php.exe" `
  -ComposerPath "C:\laragon\bin\composer\composer.phar" `
  -NodePath "C:\laragon\bin\nodejs\node-v22\node.exe" `
  -NpmPath "C:\laragon\bin\nodejs\node-v22\npm.cmd"
```

What it does, in order:

1. runs the read-only checker and stops on missing prerequisites/configuration;
2. creates `.env` only if missing; otherwise preserves it;
3. runs `composer install` only when `vendor/` is absent (lockfile based);
4. creates `APP_KEY` only when empty;
5. verifies the database target (local MySQL, `ikapi_marketplace*`, not `_test`, not production);
6. checks the connection, then runs `php artisan migrate` (never fresh/refresh/reset/wipe);
7. optionally seeds development data (explicit flag);
8. installs frontend deps only when `node_modules/vite` is absent (`npm ci`), then `npm run build`;
9. prints a PASS/SKIP summary and startup commands.

Options: `-WithDevelopmentData`, `-SkipFrontendBuild`, `-SkipDependencies`. There is no option to bypass database safety.

## 5. Development data (optional, explicit)

Add local-only values to `.env`:

```dotenv
DEVELOPMENT_SEED_PASSWORD=<at least 12 characters, local only>
DEVELOPMENT_SEED_ALLOWED_DATABASES=ikapi_marketplace
```

Then:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\setup-local.ps1 -WithDevelopmentData
```

Or directly (B8 safety still applies):

```powershell
php artisan db:seed --class=DevelopmentSeeder
```

The development password is never stored in tracked files or printed. Reruns do not reset passwords changed by a developer.

## 6. Run

Terminal 1:

```powershell
php artisan serve
```

Terminal 2:

```powershell
npm run dev
```

Open `http://127.0.0.1:8000`. `npm run build` serves compiled assets without the Vite dev server.

## 7. If PowerShell blocks scripts

Use the process-scoped flag shown above (`-ExecutionPolicy Bypass`); it does not change the machine policy. Or follow `03-manual-setup.md`. Do not disable the execution policy permanently or require administrator rights.

## 8. Expected setup output

A successful rerun reports `Existing .env preserved`, `Existing APP_KEY preserved`, `Nothing to migrate`, `SKIP Frontend dependency installation`, `PASS Frontend assets built`, and `Local setup completed`. If development seeding was not requested, accounts are not available yet (`SKIP Development seeding`).
