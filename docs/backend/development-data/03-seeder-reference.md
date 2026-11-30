# B8 / 03 — Seeder Reference

## 1. Execution order and records

| # | Seeder | Domain | Created records (first run) | Depends on |
|---|---|---|---|---|
| 0 | `DevelopmentSeeder` | entry point | guard + single transaction + summary | all below |
| 1 | `Development\IdentitySeeder` | identity | 13 users (1 admin, 6 buyers, 6 publishers), 6 buyer profiles | — |
| 2 | `Development\PublisherSeeder` | publisher | 6 publisher profiles, 4 synthetic bank accounts, 5 verifications (4 approved + 1 rejected) | identity, admin |
| 3 | `Development\CatalogSeeder` | catalog | 4 categories, 16 books (12 published, 2 draft, 1 taken_down, 1 archived), category pivots | publisher |
| 4 | `Development\CartSeeder` | cart | 3 carts, 3 cart items | identity, catalog |
| 5 | `Development\CommerceSeeder` | commerce | 10 orders, 11 order items, 12 payments, 1 payment notification | identity, catalog |
| 6 | `Development\LibrarySeeder` | library/reader | 6 entitlements, 4 reading-progress rows, 3 bookmarks | commerce |
| 7 | `Development\FinanceSeeder` | finance | 5 withdrawals, 13 status histories, 6 earnings | commerce, publisher bank accounts |
| 8 | `Development\ReviewsAndModerationSeeder` | reviews/moderation | 5 reviews, 1 publisher reply, 2 content reports | library, commerce |
| 9 | `Development\ContentSeeder` | content | 5 events, 4 news articles | identity (admin author/creator) |
| 10 | `Development\AdminActivitySeeder` | audit | 7 admin audit logs | publisher, finance, catalog, moderation |

Total on first run: **13 users, 6 publisher profiles, 16 books, 10 orders, 12 payments, 6 entitlements, 6 earnings, 5 withdrawals, 5 reviews, 5 events, 4 news articles**.

`DatabaseSeeder` remains empty and is not part of this chain.

## 2. Scenario IDs by seeder

| Seeder | Scenario IDs |
|---|---|
| Identity | ACC-ADMIN, BUYER-A, BUYER-B, BUYER-EMPTY, BUYER-INACTIVE, BUYER-SUSPENDED, BUYER-UNVERIFIED, PUBLISHER-A/B/C/D, PUBLISHER-PENDING, PUBLISHER-REJECTED |
| Publisher | PUB-01..PUB-06, BANK-01..BANK-04, VER-01..VER-05 |
| Catalog | CAT-01..CAT-04, BOOK-01..BOOK-16 (PUB-01..PUB-04 ownership, 4 visibility states) |
| Cart | CART-01, CART-02, CART-03, CART-04, CART-06 |
| Commerce | COM-01, COM-02, COM-03, COM-04, COM-05, COM-06, COM-07, COM-08 |
| Library | LIB-01..LIB-09 (LIB-10 not seeded, see §5) |
| Finance | FIN-01..FIN-04, WDR-01..WDR-05 |
| Reviews/moderation | REV-01..REV-05, MOD-01..MOD-03 |
| Content | AGD-01..AGD-05, NEWS-01..NEWS-04 |
| Audit | AUD-01..AUD-07 |

Full per-scenario fields are in `05-scenario-catalog.md`.

## 3. Invocation

```bash
php artisan db:seed --class=DevelopmentSeeder
```

Required local configuration (see `09-seeder-safety-and-repeatability.md`):

```dotenv
DEVELOPMENT_SEED_PASSWORD=<local-only, at least 12 characters>
DEVELOPMENT_SEED_ALLOWED_DATABASES=ikapi_marketplace
```

`ikapi_marketplace_test` is accepted automatically because it ends in `_test`. Production and shared staging are rejected before any write.

## 4. Rerun behavior

- Reuses records by stable natural key (email, slug, reference, business key).
- Creates only what is missing.
- Never resets a password unless `DEVELOPMENT_SEED_RESET_CREDENTIALS=true` is set explicitly.
- Preserves developer-modified values; warns when the dataset expectation differs (status, totals, unit price).
- Stops with `DevelopmentDataConflict` when an identifier belongs to an unrelated record (role mismatch, publisher owner mismatch, order buyer mismatch, payment/order mismatch, earning publisher mismatch).
- Never deletes rows and never runs `migrate:fresh`, `db:wipe` or any reset.

## 5. Safety restrictions

Every seeder calls `DevelopmentDataGuard::ensure()` itself. Invoking `IdentitySeeder`, `CommerceSeeder`, etc. directly cannot bypass environment/host/database checks.

The whole run is one transaction. The approved lifecycle is enforced before writing connected records:

- entitlements require a paid order with a paid payment;
- earnings require a paid order with a paid payment and the correct item publisher;
- reader progress/bookmarks require an active entitlement;
- reviews require an active entitlement and a paid source item;
- publisher replies use the reviewed book's publisher;
- withdrawal bank snapshots come from that publisher's stored primary account.

## 6. Deliberately not seeded

| Scenario | Reason |
|---|---|
| Community / discussion tables | Schema deferred (B2 D-29); no tables exist |
| Viewing history | Deferred (B2 D-30) |
| Event registration | Deferred (B2 D-31) |
| Reading preferences | Provisional, no table (G-09) |
| Revoked entitlement (LIB-10) | Revocation policy D-17 unapproved; status exists but no workflow |
| Cart selection (CART-07) | No `selected` column in the approved schema |
| Unavailable cart item (CART-05) | Produced by negative tests; not left as invalid persistent data |
| Pending earnings (`available_at` policy) | D-18 unapproved; available timing is not invented |
