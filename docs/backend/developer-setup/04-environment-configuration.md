# B10 / 04 — Environment Configuration

`.env` is local and gitignored. `.env.example` is the tracked template and contains no secrets. Each member has their own `APP_KEY` and database credentials.

## 1. Variable reference

| Variable | Purpose | Required locally | Example / placeholder | Sensitive | Consumer |
|---|---|---|---|---|---|
| `APP_NAME` | Application name | yes | `"IKAPI Marketplace"` | no | framework/UI |
| `APP_ENV` | Runtime environment | yes | `local` | no | Laravel, B8/B9 guards |
| `APP_KEY` | Encryption key | yes (generated per machine) | empty in template | **yes** | framework, encrypted casts, sessions |
| `APP_DEBUG` | Debug output | yes | `true` (local only) | no | framework |
| `APP_URL` | Base URL | yes | `http://localhost:8000` | no | URL generation |
| `APP_LOCALE`, `APP_FALLBACK_LOCALE`, `APP_FAKER_LOCALE` | Locale/faker | defaults | `en` | no | framework/factories |
| `BCRYPT_ROUNDS` | Password hashing cost | default | `12` | no | auth/tests |
| `LOG_*` | Logging | defaults | `stack/single/debug` | no | framework |
| `DB_CONNECTION` | DB driver | yes | `mysql` | no | Eloquent/migrations |
| `DB_HOST` | DB host | yes | `127.0.0.1` | no | connection |
| `DB_PORT` | DB port | yes | `3306` | no | connection |
| `DB_DATABASE` | Development database | yes | `ikapi_marketplace` | no | connection |
| `DB_USERNAME` | DB user | yes | local user (often `root`) | moderately | connection |
| `DB_PASSWORD` | DB password | yes if set on MySQL | empty/local | **yes** | connection |
| `DB_URL` | Alternative connection URL | must be empty/absent | empty | **yes** if used | connection (must not override target) |
| `SESSION_DRIVER` | Session store | yes | `file` | no | B6 auth |
| `SESSION_LIFETIME` | Session minutes | default | `120` | no | session |
| `SESSION_ENCRYPT` | Cookie encryption | default | `false` | no | session |
| `BROADCAST_CONNECTION` | Broadcasting | default | `log` | no | framework |
| `FILESYSTEM_DISK` | Storage disk | default | `local` | no | uploads |
| `QUEUE_CONNECTION` | Queue | default | `sync` (no worker needed) | no | framework |
| `CACHE_STORE` | Cache | default | `file` | no | framework/rate limit |
| `MAIL_MAILER` | Mail transport | default | `log` (no real email) | no | auth/mail |
| `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | Sender | default | placeholder | no | mail |
| `VITE_APP_NAME` | Frontend app name | default | `${APP_NAME}` | no | Vite |
| `DEVELOPMENT_SEED_PASSWORD` | Local development account password | only for seeding | empty placeholder | **yes (local only)** | `DevelopmentSeeder` |
| `DEVELOPMENT_SEED_ALLOWED_DATABASES` | Explicit dev database allow-list | only for seeding | empty placeholder | no | B8 guard |
| `DEVELOPMENT_SEED_RESET_CREDENTIALS` | Explicit credential reset | default false | `false` | no | B8 seeder |
| `DEVELOPMENT_SEED_REFERENCE_TIME` | Optional frozen seed clock | optional | empty | no | B8 seeder |
| `FRONTEND_DEMO_PREVIEW` | Server-side demo preview flag | optional | empty = environment default | no | B9 `DemoPreview` |

## 2. Development-only variables

- `DEVELOPMENT_SEED_*`: only read by the guarded B8 seeder; never production credentials.
- `FRONTEND_DEMO_PREVIEW`: local testing/preview switch; the production value is hard-disabled by `App\Support\Frontend\DemoPreview` regardless of this variable.
- `APP_DEBUG=true`: local only; production must not be configured from the local file.

## 3. Variables that must differ per member

- `APP_KEY` — one per local machine; never shared.
- `DB_USERNAME` / `DB_PASSWORD` — local MySQL account.
- `APP_URL`/ports only if the defaults are occupied.
- `DEVELOPMENT_SEED_PASSWORD` — local-only value; choose your own.

## 4. Variables that need reload/restart

After editing `.env` while Laravel runs:

- restart `php artisan serve`/queue processes;
- if a stale configuration cache exists, run `php artisan config:clear` (targeted; do not clear unrelated caches blindly);
- Vite dev server does not read `.env` for database, but `VITE_*` values need a restart/rebuild.

## 5. Testing configuration

`phpunit.xml` forces testing values regardless of `.env`:

- `APP_ENV=testing`
- `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_DATABASE=ikapi_marketplace_test`
- `CACHE_STORE=array`, `SESSION_DRIVER=array`, `QUEUE_CONNECTION=sync`, `MAIL_MAILER=array`

`tests/TestCase.php` additionally refuses a database that does not end in `_test` or a non-local host. There is currently no `.env.testing.example`; the forced phpunit configuration is authoritative.

## 6. Payment/Midtrans boundary

Midtrans keys/SDK are **not required** for local setup. The shared foundation does not call any gateway, and seeded payment records are synthetic. The payment branch (`ghazy`) will add sandbox configuration later when the feature is implemented.
