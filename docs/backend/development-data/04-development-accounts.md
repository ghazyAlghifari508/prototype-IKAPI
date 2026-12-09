# Development Accounts

Three synthetic accounts, one per role. All use the password `password`.

| Email | Role | Status | Profile |
|---|---|---|---|
| `admin@email.com` | admin | active | none |
| `pembeli@email.com` | buyer | active | one buyer profile |
| `penerbit@email.com` | publisher | active | one approved publisher profile (`penerbit-utama`) |

## Seeding

```bash
php artisan db:seed --class=DevelopmentSeeder
```

The seeder is still guarded: it refuses production/staging, non-MySQL connections, remote hosts, and databases that are neither `*_test` nor listed in `DEVELOPMENT_SEED_ALLOWED_DATABASES`. The password is fixed by the seeder (`DevelopmentSeeder::PASSWORD`), hashed by Laravel, and reset on every run.

No public endpoint creates these accounts.

## Login

Use the real `POST /masuk` endpoint. Administrator login requires `portal=admin` in the form.

| Account | Landed page |
|---|---|
| `pembeli@email.com` | `/akun/perpustakaan` |
| `penerbit@email.com` | `/penerbit` |
| `admin@email.com` | `/admin` |

These are local-only credentials. Do not reuse the emails or password outside a development database.
