# B12 / 02 — Runtime and Database Validation

## 1. Runtime

| Requirement | Actual | Status |
|---|---|---|
| Operating system | Windows 10.0.26200 (x64) | PASS |
| PHP | 8.4.27 (ZTS, VS17 x64) | PASS (composer requires ^8.4) |
| PHP extensions | pdo, pdo_mysql, mbstring, openssl, tokenizer, xml, dom, ctype, json, filter, hash, session, fileinfo, curl, bcmath, gd, intl, zip | PASS |
| Composer | 2.9.2 | PASS |
| Laravel | 13.42.0 | PASS |
| Node.js | v24.20.0 | PASS (package requires modern Node) |
| npm | 12.0.2 | PASS |
| MySQL server | 8.4.3 | PASS |
| Git | available (`C:\Program Files\Git\cmd\git.exe`) | PASS |
| PowerShell | Windows PowerShell, scripts parsed and executed | PASS (see 06) |

Dependency state: `composer.lock` and `package-lock.json` present and unmodified; `composer install`/`npm ci` are lockfile-based in B10. `php artisan --version` and `php artisan route:list` bootstrap successfully.

## 2. Configuration checks (no secrets shown)

- `APP_KEY` present.
- Default connection: `mysql`, host `127.0.0.1`, database `ikapi_marketplace`.
- `DB_URL` absent, so host/database values are authoritative.
- Session driver, cache store, queue connection and mailer resolve through normal Laravel configuration.
- Development seeding configuration exists in `config/development-data.php`; preview switch in `config/frontend-transition.php`.
- Frontend build uses the Vite configuration in the repository.

## 3. Database safety and isolation

| Purpose | Driver | Target | Isolation verified | Mutation permitted |
|---|---|---|---|---|
| Normal development | mysql | `ikapi_marketplace` @ 127.0.0.1 | Separate from tests | Only normal `migrate`, no destructive reset |
| Automated testing | mysql | `ikapi_marketplace_test` @ 127.0.0.1 | Yes | RefreshDatabase only |
| Fresh setup validation | mysql | `ikapi_marketplace_fresh` @ 127.0.0.1 | Yes, disposable | Fresh setup only |
| Fresh workspace test DB | mysql | `ikapi_marketplace_fresh` | Yes | Setup validation |

Isolation evidence:

1. `phpunit.xml` forces `APP_ENV=testing`, `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_DATABASE=ikapi_marketplace_test`, and `DB_URL=` with `force="true"` for both `env` and `server`.
2. No `.env.testing` exists that could override the forced values.
3. A bootstrap probe with `DB_DATABASE=ikapi_marketplace_test` reported exactly `mysql / 127.0.0.1 / ikapi_marketplace_test`, `url=NULL`.
4. Migration, seeding and rollback commands were run only with the explicit `DB_DATABASE=ikapi_marketplace_test` or on the disposable fresh database. No destructive command touched `ikapi_marketplace`.

## 4. Migration validation

- Fresh database: `php artisan migrate:fresh --force` applied all migrations successfully. Result: 34 tables (including `migrations`), 41 foreign keys, 31 non-primary unique indexes.
- Migration count: 29 files (3 framework + 26 application).
- Existing database: a second `php artisan migrate --force` reported `Nothing to migrate.`
- Rollback: `php artisan migrate:rollback --force` on the disposable database rolled every batch back; 1 table remained (`migrations`). Re-running `migrate --force` restored 34 tables, and the development seeder completed again.
- Migration ordering and foreign-key dependencies applied cleanly on MySQL 8.4.

## 5. Schema parity and integrity

Existing automated coverage: `ModelSchemaParityTest`, `SchemaStructureTest`, `CommerceConstraintsTest`, `FinancialConstraintsTest`, `ReferentialIntegrityTest` — all passed in the full suite (see 10).

Live SQL checks on the seeded disposable database:

| Check | Violations |
|---|---|
| Orders where `total <> subtotal - discount_total + service_fee` | 0 |
| Orders where `subtotal <> SUM(order_items.subtotal)` | 0 |
| Payments where `amount <> order.total` | 0 |
| Order items where `subtotal <> unit_price*quantity - discount_amount` | 0 |
| Publisher earnings where `net_amount <> gross_amount - platform_fee_amount` | 0 |
| Publisher earnings whose order item belongs to another publisher | 0 |
| Withdrawals with completion/review before request | 0 |
| Orphan entitlements (missing buyer or book) | 0 |

Approved monetary representation is integer IDR (`int` columns, `currency` char(3)), which matches B2 and avoids float precision loss. No new financial formula was introduced.

## 6. Models, relationships and enums

- 25 models, 12 backed enums, all enums covered by `EnumsTest` and model casts.
- Critical relationships are exercised with persisted records in the model suites and authorization fixtures: users/profiles, publisher/books, books/categories, carts/items, orders/items, payments/orders, entitlements/books, reading progress/bookmarks, reviews/replies, publisher finance/withdrawals, content.
- Hidden attributes verified: `User::$hidden` (password, remember_token), `Book::$hidden` (file_path), `PublisherBankAccount::$hidden` (account_number), `Withdrawal::$hidden` (bank_account_number, proof_path).
- Policy/model pairing: 21 policies map to existing models; BuyerProfile, CartItem, PaymentNotification and WithdrawalStatusHistory intentionally have no direct policy (governed through their parent resources).

## 7. Limitations

- MySQL compatibility is verified on MySQL 8.4.3 only; other versions are not part of the approved scope.
- No SQLite fallback was used or introduced.
- Production database migration and data-volume behaviour were not tested.
