# B10 / 07 — Running and Testing the Application

## 1. Development servers

Terminal 1:

```powershell
php artisan serve
```

Default URL: `http://127.0.0.1:8000`. Stop with `Ctrl+C`.

Terminal 2:

```powershell
npm run dev
```

Vite default: `http://localhost:5173`; it is used by Laravel’s Vite integration for live asset updates. Stop with `Ctrl+C`.

Both are required for the normal development experience. Laravel alone serves built assets only if `npm run build` has been run and `public/build/manifest.json` exists.

## 2. Port conflicts

- Laravel: `php artisan serve --port=8001` (then open that port).
- Vite: `npm run dev -- --port=5174`; allow the new origin in the Laravel/Vite configuration only if needed.
- MySQL: change `DB_PORT` if the server uses another port.

Never kill arbitrary processes automatically. Identify the owner first (`netstat -ano` / Task Manager) and stop only your own server.

## 3. Build assets

```powershell
npm run build
```

Use for a production-like local run or when you do not want the Vite dev server. Build output follows `.gitignore` (`/public/build` is not committed). Do not delete generated assets manually unless rebuilding.

## 4. Queue, mail, cache

Current defaults:

- `QUEUE_CONNECTION=sync` — no worker required.
- `MAIL_MAILER=log` — no real email sent; check `storage/logs/laravel.log`.
- `CACHE_STORE=file` — no Redis required.

When a PIC introduces a real queued/mail feature, that PIC documents the new process. B10 does not require Redis/mail servers.

## 5. Automated tests

```powershell
php artisan test
```

- `phpunit.xml` forces `APP_ENV=testing`, MySQL `ikapi_marketplace_test`, array cache/session, sync queue, array mail.
- `tests/TestCase.php` refuses a non-`_test` database or non-local host.
- The test database is disposable; do not store important data there.
- MySQL is not silently replaced by SQLite.

Targeted commands:

```powershell
php artisan test tests/Feature/Transition
php artisan test tests/Feature/Seeders
php artisan test tests/Feature/Auth
```

## 6. Static checks

```powershell
vendor/bin/phpstan analyse --memory-limit=1G
vendor/bin/pint --test app config database routes tests/Feature/Transition
```

`composer test` runs repo-wide Pint; some pre-B10 baseline migration/test files are not Pint-clean, so the scoped command above is the actionable check. `composer test` is not a setup step.

## 7. What “works” means

- Setup success ≠ all features implemented. Many screens still use approved fixtures/demo preview until their PIC lands the database integration.
- `DemoPreview` is on for local/testing, hard-off in production. If disabled (`FRONTEND_DEMO_PREVIEW=false`), demo modules do not run; that is intentional, not a setup failure.
- Browser QA/visual regression is not part of B10.
