> **Retired:** the B8 development dataset and its per-domain seeders were replaced by a minimal three-account `DevelopmentSeeder`. See `docs/backend/development-data/04-development-accounts.md`. This document is kept as a historical record.

# B8 / 09 — Seeder Safety and Repeatability

## 1. Environment safeguards

`DevelopmentDataGuard::ensure()` is called by the central seeder **and every domain seeder**. It refuses to continue unless all checks pass, before any write:

| Check | Accepted |
|---|---|
| Application environment | `local` or `testing` only; `production`/`staging` rejected even if `APP_ENV` is manually changed |
| Default connection | `mysql` only |
| `DB_URL` | must be empty (otherwise the effective target is ambiguous) |
| Host | `127.0.0.1`, `localhost` or `::1` |
| Database | ends with `_test`, **or** is explicitly listed in `DEVELOPMENT_SEED_ALLOWED_DATABASES` |
| Password | `DEVELOPMENT_SEED_PASSWORD` set, at least 12 characters |

A database name containing `_test` alone is not treated as sufficient for a shared environment: the environment and host checks still apply. Production deployment cannot run the seeder because `APP_ENV=production` fails first.

## 2. Allowed targets

| Target | Allowed | How |
|---|---|---|
| `ikapi_marketplace_test` | yes | automatic `_test` suffix |
| Local `ikapi_marketplace` | only with explicit opt-in | `DEVELOPMENT_SEED_ALLOWED_DATABASES=ikapi_marketplace` |
| Shared staging / remote MySQL | no | remote host and non-local environment are rejected |
| Production | no | environment and guard |

Verify the effective target before seeding (read-only):

```bash
php artisan db:show
php artisan migrate:status
```

## 3. Explicit invocation

```bash
php artisan db:seed --class=DevelopmentSeeder
```

`php artisan db:seed` (default `DatabaseSeeder`) is intentionally a no-op. `composer setup` runs `migrate --seed`; because `DatabaseSeeder` creates nothing, setup remains safe. B10 may add an explicit development option; B8 does not rewrite the setup workflow.

Nested seeders (`Development\IdentitySeeder`, etc.) are callable directly for debugging but still run the same guard and fail on missing prerequisites.

## 4. No external side effects

The seeders and factories do not:

- contact Midtrans or create Snap transactions;
- send email/SMS or queue notifications;
- perform payouts or bank calls;
- call production APIs;
- upload files;
- run any model observer that performs business workflow (there are none in B5).

`payment_notifications` contains one synthetic row with `signature_verified=false` and `processing_result='seeded'`. It is not a gateway callback.

## 5. Rerun behavior

| Situation | Behavior |
|---|---|
| Missing record | created |
| Existing record with same identity | reused |
| Existing developer-modified name/status/total/price | preserved; warning when the dataset expectation differs |
| Changed password | preserved |
| Unrelated record using a stable email/slug/reference | `DevelopmentDataConflict`, scenario stops |
| Existing withdrawal with same publisher+amount | treated as the seeded row; amounts are unique in this dataset |
| Audit log with same actor+action+target | not duplicated |
| Payment notification with same payload hash | not duplicated |

No seeder deletes a row, truncates a table, resets an auto-increment, or silently overwrites data.

## 6. Credential handling

- Password hash is generated with Laravel `Hash` and stored through the `hashed` cast.
- A password changed by a developer is never reset on rerun.
- Explicit reset: set `DEVELOPMENT_SEED_RESET_CREDENTIALS=true` for one run, then remove it.
- Never commit `DEVELOPMENT_SEED_PASSWORD`; `.env.example` contains only an empty placeholder.

## 7. Collision handling

Fatal identities:

- user email owned by a different role;
- publisher slug owned by another user;
- book slug owned by another publisher;
- order reference owned by another buyer;
- payment reference attached to another order;
- order item publisher mismatch;
- earning publisher mismatch;
- withdrawal publisher mismatch.

When a collision is fatal, the transaction rolls back and the message names the record. There is no fallback to "first available" data.

## 8. Transaction and recovery

- `DevelopmentSeeder` wraps all domains in one `DB::transaction` (3 attempts for transient deadlock).
- Each domain seeder has its own transaction for direct invocation.
- A failure leaves no partial purchase: orders, payments, entitlements, earnings and withdrawals roll back together.
- Fix the root cause and rerun on the verified target. Do not solve a duplicate/collision by deleting the database.

## 9. Full reset procedure (disposable database only)

Only if a disposable local/test database must be rebuilt:

```bash
php artisan db:show            # verify host + database name
php artisan migrate:fresh --seed   # ONLY on a disposable *_test database
```

Never run `migrate:fresh`, `migrate:refresh`, `migrate:reset` or `db:wipe` on a normal development database, shared database, staging or production. B8 did not run any destructive command on the development database.

## 10. Troubleshooting

| Symptom | Cause | Fix |
|---|---|---|
| `Refusing to seed development data in environment` | `APP_ENV` not local/testing | Run locally; never force production |
| `Refusing ... database [...]` | DB not `_test` and not allow-listed | Add the local DB name to `DEVELOPMENT_SEED_ALLOWED_DATABASES` |
| `DB_URL is set` | URL overrides host/database | Unset `DB_URL` or configure host/database explicitly |
| `DEVELOPMENT_SEED_PASSWORD` | missing/too short | Set a local-only 12+ character value |
| `DevelopmentDataConflict` | identifier belongs to another record | Inspect the named record; do not delete the database |
| Pending deadlines look old | rerun preserves first-run values | Delete only that scenario's rows if intentional, or rebuild a disposable DB |
