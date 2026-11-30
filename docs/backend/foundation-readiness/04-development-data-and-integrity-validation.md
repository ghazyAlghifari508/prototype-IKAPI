# B12 / 04 — Development Data and Integrity Validation

## 1. Inventory

- Factories: 25 (`database/factories/`), all persisted in `ModelFactoriesTest`.
- Seeders: 12 — central `DevelopmentSeeder` plus identity, publisher, catalog, cart, commerce, library, reviews/moderation, finance, content, admin activity, and shared support classes.
- Development accounts: 13, emails ending `@example.test`.
- All factories and seeders are deterministic for identifiers and use no external services.

## 2. First-run seeding (disposable `ikapi_marketplace_test`)

Explicit command: `php artisan db:seed --class=DevelopmentSeeder --force` with `DEVELOPMENT_SEED_PASSWORD` supplied through the environment.

| Table | Exact rows |
|---|---|
| users | 13 |
| buyer_profiles | 6 |
| publisher_profiles | 6 |
| publisher_verifications | 5 |
| books | 16 |
| categories | 4 |
| book_categories | 22 |
| carts | 3 |
| cart_items | 3 |
| orders | 10 |
| order_items | 11 |
| payments | 12 |
| payment_notifications | 1 |
| book_entitlements | 6 |
| reading_progress | 4 |
| bookmarks | 3 |
| reviews | 5 |
| review_replies | 1 |
| content_reports | 2 |
| publisher_earnings | 6 |
| withdrawals | 5 |
| withdrawal_status_histories | 13 |
| admin_audit_logs | 7 |
| events | 5 |
| news_articles | 4 |

Connected scenarios present in the data:

- COM-01 awaiting payment/pending, COM-02 paid/paid, COM-03 failed, COM-04 expired, COM-05 cancelled.
- COM-06 retryable order with three payment attempts.
- COM-07 paid multi-publisher order.
- COM-08 second-buyer orders and entitlements for ownership tests.
- LIB-01...04 owned/empty libraries, reading progress and bookmarks.
- REV-01...05 reviews with replies and moderation states; eligibility restricted to entitled buyers.
- FIN/WDR: available/reserved/withdrawn earnings, withdrawal lifecycle histories with ordered timestamps.

## 3. Accounts and credentials

All 13 seeded accounts were verified with `Hash::check` against the configured development password: 1 administrator, 7 buyers (including inactive, suspended, unverified and empty-library scenarios), 5 publishers (approved, pending, rejected) plus the administrator. No plaintext password is stored.

## 4. Rerun safety

A controlled unrelated user row (`b12-marker@example.test`) was inserted, the seeder was rerun, and:

- All table row counts were unchanged (no duplicates).
- The marker row still existed.
- No password was reset and no unrelated record was deleted.

The seeder also re-ran successfully after a full rollback + re-migrate cycle.

## 5. Guard behaviour

Observed refusals (RuntimeException before any write):

- Production environment: `Refusing to seed development data in environment [production]. Allowed: local, testing.`
- Non-test database without allow-list: `Refusing to seed development data into database [ikapi_marketplace_fresh]...`
- Guard also rejects non-`mysql` connections and non-empty `DB_URL`.
- Each nested domain seeder invokes the same guard, so direct invocation cannot bypass it.

## 6. Integrity checks

Zero violations for order totals, order subtotal vs items, payment amount vs order total, item decomposition, earnings net formula, cross-publisher earnings attribution, withdrawal timelines, and orphan entitlements (details in 02).

Cart ownership, duplicate cart-item rules, entitlement eligibility and review eligibility are covered by the seeders and by the factory/authorization suites.

## 7. Limitations

- The platform-commission/fee formula remains an approved open decision (D-12); seeded financial records use documented zero/default components and are internally consistent, not a policy claim.
- Synthetic payment records are not Midtrans settlements; they represent internal lifecycle states only.
