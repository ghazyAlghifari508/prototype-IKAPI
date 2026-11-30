# B10 / 03 — Manual Setup

Use when PowerShell automation is unavailable. Same safety rules: never overwrite a valid `.env`/APP_KEY, never reset the database, never run development seeders on production.

## 1. Verify tools

```powershell
git --version
php -v
php -m
composer --version
node --version
npm --version
```

MySQL server must be running. If a command is not recognized, add its folder to PATH for the current terminal, e.g.:

```powershell
$env:PATH = "C:\path\to\php;" + $env:PATH
```

This changes the terminal session only.

## 2. Dependencies (locked versions)

```powershell
composer install --no-interaction --prefer-dist
npm ci --no-audit --no-fund
```

Do not use `composer update` for onboarding. Do not delete lockfiles. If `package-lock.json` is missing, the repo is incomplete — restore it instead of running `npm install` blindly.

## 3. Environment file

```powershell
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
```

Edit `.env` with your local MySQL credentials. Never paste the file into chat or commits.

## 4. Application key

Only when `APP_KEY=` is empty:

```powershell
php artisan key:generate   # only when APP_KEY is empty
```

A valid key is never regenerated: it would break encrypted bank fields, cookies and sessions.

## 5. Database

Create once:

```sql
CREATE DATABASE IF NOT EXISTS ikapi_marketplace
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
```

Verify the effective target (do not rely on `.env` alone):

```powershell
php artisan db:show
php artisan migrate:status
```

If configuration was cached after editing `.env`:

```powershell
php artisan config:clear
```

## 6. Migrations

```powershell
php artisan migrate
```

Never use `migrate:fresh`, `migrate:refresh`, `migrate:reset` or `db:wipe` on a development/shared database.

## 7. Development data (optional)

```dotenv
DEVELOPMENT_SEED_PASSWORD=<12+ chars, local only>
DEVELOPMENT_SEED_ALLOWED_DATABASES=ikapi_marketplace
```

```powershell
php artisan db:seed --class=DevelopmentSeeder
```

## 8. Frontend build

```powershell
npm run build
```

## 9. Run

```powershell
php artisan serve
```

```powershell
npm run dev
```

## 10. Final verification

```powershell
php artisan --version
php artisan migrate:status
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\check-environment.ps1
```

Signs of success: Laravel boots, no pending migrations, DB connection reachable, assets built, development accounts available (if seeded). Feature business logic may still be pending; that is not a setup failure.
