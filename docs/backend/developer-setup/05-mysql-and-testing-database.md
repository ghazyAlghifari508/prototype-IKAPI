# B10 / 05 — MySQL and Testing Database

## 1. Instances and names

| Purpose | Database | Notes |
|---|---|---|
| Local development | `ikapi_marketplace` | Each member has their own MySQL instance with this name |
| Automated tests | `ikapi_marketplace_test` | Disposable; forced by `phpunit.xml`; may be reset by tests |

Shared schema comes from `database/migrations/`; members never create tables manually and never design a separate schema.

## 2. Create the databases (once)

```sql
CREATE DATABASE IF NOT EXISTS ikapi_marketplace
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

CREATE DATABASE IF NOT EXISTS ikapi_marketplace_test
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
```

`utf8mb4_unicode_ci` matches the B4 configuration. Do not use `DROP DATABASE` as a setup step.

## 3. MySQL account

Any local account with privileges on these two databases works. A dedicated user is preferred over root:

```sql
CREATE USER 'ikapi_local'@'localhost' IDENTIFIED BY '<local password>';
GRANT ALL PRIVILEGES ON ikapi_marketplace.* TO 'ikapi_local'@'localhost';
GRANT ALL PRIVILEGES ON ikapi_marketplace_test.* TO 'ikapi_local'@'localhost';
```

Do not grant global privileges unless your local policy requires it. Use the smallest privilege set that lets migrations and runtime work.

## 4. Effective connection verification

Before any migration/seeding:

```powershell
php artisan db:show
php artisan migrate:status
```

`db:show` reports the effective driver/host/database/server version without printing the password. If the target is wrong, fix `.env`; do not migrate “to see what happens”.

Check for a stale config cache (`bootstrap/cache/config.php`). If present after editing `.env`, run `php artisan config:clear`.

## 5. Migration behavior

- Normal: `php artisan migrate` applies only pending migrations.
- Existing database: no reset; developer data is preserved.
- Failure: identify target + failing migration + exception; do not use `migrate:fresh` as a universal fix.
- Destructive commands (`migrate:fresh`, `migrate:refresh`, `migrate:reset`, `db:wipe`) are reserved for a dedicated disposable database only.

## 6. Testing isolation

Testing uses a different database and environment:

```text
APP_ENV=local   → ikapi_marketplace       (development data)
APP_ENV=testing → ikapi_marketplace_test  (disposable test data)
```

`phpunit.xml` forces the connection values; `tests/TestCase.php` refuses a database whose name does not end in `_test` or a host that is not localhost. Do not point tests at the development database. Do not store important records in the testing database — automated tests can reset its schema.

## 7. MySQL versus MariaDB

The approved/tested engine is **MySQL 8.4.3**. MariaDB is not approved as a drop-in replacement; schema compatibility has not been validated for this project. If MariaDB is the only local option, treat it as unsupported and report the limitation instead of silently switching.

## 8. Seeding target

Development seeding additionally requires:

- `APP_ENV=local` or `testing` (B8 guard);
- local host and non-production environment;
- `DEVELOPMENT_SEED_ALLOWED_DATABASES=ikapi_marketplace`;
- `DEVELOPMENT_SEED_PASSWORD` set locally.

The guard refuses a `_test` database for the normal development seed? See `docs/backend/development-data/09-seeder-safety-and-repeatability.md`; the test database is accepted automatically for dataset tests, while normal local setup targets `ikapi_marketplace`.
