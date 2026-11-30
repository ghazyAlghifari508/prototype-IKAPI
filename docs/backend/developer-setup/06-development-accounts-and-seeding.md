# B10 / 06 — Development Accounts and Seeding

Development data comes only from the guarded B8 seeder. There is no public/demo-account endpoint and no hardcoded production/admin credential.

## 1. Credential initialization

Add to local `.env` (never commit):

```dotenv
DEVELOPMENT_SEED_PASSWORD=<at least 12 characters, local only>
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

The password is hashed with Laravel’s hasher. It is not printed in console logs and not stored in `.env.example`. Reruns do not reset a password a developer changed; explicit reset requires `DEVELOPMENT_SEED_RESET_CREDENTIALS=true` for one run.

## 2. Accounts (actual identifiers)

| Email | Role | Status | Publisher approval / purpose |
|---|---|---|---|
| `admin@example.test` | admin | active | moderation, approvals, withdrawals |
| `buyer.a@example.test` | buyer | active | primary buyer, 8 orders, 4 owned books |
| `buyer.b@example.test` | buyer | active | cross-buyer ownership |
| `buyer.empty@example.test` | buyer | active | empty cart/library/history |
| `buyer.inactive@example.test` | buyer | inactive | login denial |
| `buyer.suspended@example.test` | buyer | suspended | suspension handling |
| `buyer.unverified@example.test` | buyer | active | `email_verified_at = null` |
| `publisher.a@example.test` | publisher | active | approved `kiblat-buku-utama` |
| `publisher.b@example.test` | publisher | active | approved `upi-press` |
| `publisher.c@example.test` | publisher | active | approved `itb-press` |
| `publisher.d@example.test` | publisher | active | approved `geger-sunten`, no sales |
| `publisher.pending@example.test` | publisher | active | pending `angkasa-bandung` |
| `publisher.rejected@example.test` | publisher | active | rejected `pustaka-pelangi` |

Login uses the real B6 endpoint `POST /masuk`; administrator login passes `portal=admin`. No account bypasses authentication/authorization.

## 3. Dataset and scenarios

First run creates: 13 users, 6 publisher profiles, 4 bank accounts, 4 categories, 16 books, 3 carts, 10 orders, 12 payments, 6 entitlements, 6 earnings, 5 withdrawals, 5 reviews, 5 events, 4 news articles.

Use `docs/backend/development-data/05-scenario-catalog.md` for COM/LIB/REV/FIN/WDR/AGD/NEWS scenario IDs. Payment/order records are **synthetic**; they are not Midtrans transactions and grant no real entitlement outside the seeded data.

## 4. Rerun and existing data

- Stable identities (email/slug/order reference) prevent duplicates.
- Developer-modified records are preserved; conflicting identities stop with a clear error.
- Seeding only creates missing records; it does not migrate, reset or delete.
- Do not use `migrate:fresh` to fix a seeder error; fix the actual conflict or use a disposable database intentionally.

## 5. Verification

```powershell
php artisan tinker --execute="echo App\Models\User::where('email','buyer.a@example.test')->count();"
```

Then log in through `/masuk` with your local password. Inactive/suspended accounts must fail; pending publisher is redirected to the status page.
