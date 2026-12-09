# Development Seeder Reference

## What it creates

`DevelopmentSeeder` is the only development seeder. It creates exactly three users:

| Email | Role | Related records |
|---|---|---|
| `admin@email.com` | admin | — |
| `pembeli@email.com` | buyer | one `buyer_profiles` row |
| `penerbit@email.com` | publisher | one approved `publisher_profiles` row (`penerbit-utama`) |

Password: `password` (hashed by the `User` model cast). It also upserts two synthetic books (`laskar-aksara-pasundan`, `pendidikan-karakter-sunda`) with demo-only file paths for the prototype cart/payment flow. No orders, payments, entitlements, reviews, finance, content, or audit rows are created.

The former `Database\Seeders\Development\*` dataset seeders were removed. `DatabaseSeeder` remains empty.

## Invocation

```bash
php artisan db:seed --class=DevelopmentSeeder
```

Optional local allow-list for a non-`_test` database:

```dotenv
DEVELOPMENT_SEED_ALLOWED_DATABASES=ikapi_marketplace
```

`ikapi_marketplace_test` is accepted automatically. Production and shared staging are rejected before any write.

## Rerun behavior

- Looks up each account by email and updates it in place.
- Resets role, status, profile and password to the values above; no duplicates.
- Never deletes unrelated rows, never runs `migrate:fresh`, `db:wipe` or any reset.
- Runs in one transaction.

## Safety

`DevelopmentDataGuard::ensure()` runs before any write and rejects non-local environments, non-MySQL connections, `DB_URL`, remote hosts, and databases that are not allow-listed.
