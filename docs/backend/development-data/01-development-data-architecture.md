# B8 / 01 — Development Data Architecture

Phase: **B8**. Branch: `feature/backend-foundation`. No migration, enum, relationship or mass-assignment change was made.

## 1. Layer responsibilities

| Layer | Location | Responsibility | Must not |
|---|---|---|---|
| Model factory | `database/factories/` | Reusable, schema-valid record generation for tests and seeders; explicit states from approved enums | Run fulfillment, call Midtrans, send mail/payout, invent a fee formula |
| Development seeder | `database/seeders/Development/` | Stable, connected scenario identities and cross-domain records | Act as a runtime business service; grant production shortcuts |
| Central seeder | `database/seeders/DevelopmentSeeder.php` | Guard, one transaction, dependency order, summary | Be called by `DatabaseSeeder` or any HTTP route |
| Reference data | none | No approved mandatory reference dataset exists in B1–B7 | Turn prototype categories into "production reference" without a requirement |
| Business service | owned by each PIC | Checkout, fulfillment, withdrawal processing, CRUD | Be implemented in B8 |

Factories are generic; the development dataset is deterministic. A test that needs one buyer or one book uses a factory and never runs the whole seeder.

## 2. Development-only boundary

`DatabaseSeeder` is deliberately empty. `php artisan db:seed` creates nothing, so framework setup and any non-local environment cannot accidentally receive demo accounts or synthetic financial records.

The only entry point is explicit:

```bash
php artisan db:seed --class=DevelopmentSeeder
```

It is guarded by `Database\Seeders\Development\Support\DevelopmentDataGuard`, which refuses to run unless environment, connection, host, database and credentials all match the dev policy. See `09-seeder-safety-and-repeatability.md`.

## 3. Data flow and dependency order

```text
IdentitySeeder (users, buyer profiles)
        |
        v
PublisherSeeder (publisher profiles, verifications, bank accounts)
        |
        v
CatalogSeeder (categories, books, book_categories)
        |
        +-------------------+
        v                   v
CartSeeder            (future viewing history — deferred)
        |
        v
CommerceSeeder (orders, order_items, payments, payment_notifications)
        |
        +-------------------+-------------------+
        v                   v                   v
LibrarySeeder        FinanceSeeder       ReviewsAndModerationSeeder
(entitlements,       (withdrawals,       (reviews, replies, reports)
 progress,           earnings,
 bookmarks)          status histories)
        |                   |
        +---------+---------+
                  v
           ContentSeeder (events, news_articles)
                  |
                  v
           AdminActivitySeeder (admin audit logs)
```

`DevelopmentSeeder` wraps the whole sequence in one `DB::transaction`. A failure while creating a connected purchase rolls back orders, items, payments, entitlements, earnings and withdrawals together. Each domain seeder also opens a transaction so direct invocation stays atomic.

## 4. Cross-domain resolution

Seeders never use auto-increment IDs. They resolve records through stable business identifiers:

- accounts → `users.email` (`buyer.a@example.test`, …)
- publishers → `publisher_profiles.slug` (`kiblat-buku-utama`, …)
- books → `books.slug` (`laskar-aksara-pasundan`, …)
- orders → `orders.reference` (`DEV-ORD-0001`, …)
- payments → `payments.merchant_reference` (`DEV-PAY-0001`, …)
- withdrawals → `(publisher_profile_id, amount)` because the schema has no public withdrawal reference

Missing dependencies throw a clear `DevelopmentDataConflict`; there is no "first available user" fallback.

## 5. Testing data strategy

- Generic tests: factories only.
- Development parity: explicit development seeder on a disposable `_test` database.
- No test depends on the whole dataset unless it validates the dataset itself.
- Connected dataset tests own the business invariants: paid order ↔ paid payment ↔ entitlement ↔ earning, reservation ↔ withdrawal, review ↔ entitlement, bookmark/progress ↔ entitlement.

## 6. Idempotency model

| Entity | Natural key | Rerun behavior |
|---|---|---|
| User | email | Reuse; role mismatch is a hard conflict; status is preserved |
| Buyer profile | user_id | Reuse |
| Publisher profile | slug | Reuse; ownership mismatch is hard conflict |
| Bank account | publisher has any account | Reuse |
| Verification | publisher + decision | Reuse |
| Category | slug | Reuse |
| Book | slug | Reuse; publisher mismatch is hard conflict |
| Cart | user_id | Reuse |
| Cart item | cart + book | Reuse |
| Order | reference | Reuse; buyer mismatch is hard conflict |
| Order item | order + book | Reuse; publisher mismatch is hard conflict |
| Payment | merchant_reference | Reuse; order mismatch is hard conflict |
| Entitlement | user + book | Reuse |
| Reading progress | user + book | Reuse |
| Bookmark | user + book + position | Reuse |
| Review | user + book | Reuse |
| Review reply | review_id | Reuse |
| Content report | reporter + target | Reuse |
| Earning | order_item_id | Reuse; publisher mismatch is hard conflict |
| Withdrawal | publisher + amount | Reuse; amount uniqueness is documented |
| Audit log | actor + action + target | Reuse |
| Event / news | slug | Reuse |

Money, totals and status values are never recalculated over an existing record. Developer edits are preserved and reported when the dataset expectation differs.

## 7. Clock strategy

All scenarios share one anchor: `DevelopmentData::referenceTime()`. It is `now` unless `DEVELOPMENT_SEED_REFERENCE_TIME` pins an ISO timestamp. Pending payments receive deadlines relative to first creation (`+24h`, `+2h`), so the dataset does not turn every pending payment into an expired one weeks later. Reruns preserve the developer-visible deadline instead of silently extending it.

Automated tests freeze the clock with `Date::setTestNow()`.
