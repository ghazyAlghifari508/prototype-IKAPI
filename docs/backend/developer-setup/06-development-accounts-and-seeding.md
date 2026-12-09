# B10 / 06 — Development Accounts and Seeding

Development accounts come only from `DevelopmentSeeder`. There is no public/demo-account endpoint.

## 1. Run the seeder

Add the local database to `.env` (never commit):

```dotenv
DEVELOPMENT_SEED_ALLOWED_DATABASES=ikapi_marketplace
```

Run explicitly:

```powershell
php artisan db:seed --class=DevelopmentSeeder
```

or through setup:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\setup-local.ps1 -WithDevelopmentData
```

## 2. Accounts

| Email | Role | Status | Notes |
|---|---|---|---|
| `admin@email.com` | admin | active | administrator portal |
| `pembeli@email.com` | buyer | active | buyer profile |
| `penerbit@email.com` | publisher | active | approved publisher profile |

Password for all three: `password`. It is hashed with Laravel’s hasher and reset on every seeder run.

Login uses the real B6 endpoint `POST /masuk`; administrator login passes `portal=admin`.

## 3. Rerun behavior

- Accounts are matched by email and updated in place; reruns create no duplicates.
- The seeder only manages these three accounts and their profiles.
- Do not use `migrate:fresh` to fix a seeder error.

## 4. Verification

```powershell
php artisan tinker --execute="echo App\Models\User::where('email','pembeli@email.com')->count();"
```

Then log in through `/masuk` with `password`.
