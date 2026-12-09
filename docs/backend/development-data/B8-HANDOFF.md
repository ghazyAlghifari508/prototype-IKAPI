> **Retired:** the B8 development dataset and its per-domain seeders were replaced by a minimal three-account `DevelopmentSeeder`. See `docs/backend/development-data/04-development-accounts.md`. This document is kept as a historical record.

# B8 HANDOFF — Seeders, Factories & Development Data → B9

## A. Phase summary

B8 menyediakan satu shared, connected, deterministic development dataset di atas schema B4 dan model/enum B5, dapat diautentikasi melalui B6 dan diotorisasi melalui B7.

Yang tersedia:

- 25 model factory (24 baru + `UserFactory` diperluas) dengan states dari enum aktual.
- 1 central guarded seeder + 10 domain seeder.
- 13 akun development (admin, 6 buyer, 6 publisher) dengan password hash Laravel.
- 16 buku (12 published, 2 draft, 1 taken_down, 1 archived) dari judul prototype.
- 3 cart, 10 order, 11 order item, 12 payment/attempt, 6 entitlement, 4 progress, 3 bookmark, 5 review, 1 reply, 2 report, 6 earning, 5 withdrawal, 5 event, 4 news, 7 audit log.
- 70 focused B8 tests (factory, seeder, dataset, safety, auth) + full regression suite.
- Dokumentasi arsitektur, factory, seeder, akun, katalog skenario, readiness, konsistensi commerce/finance, fixture mapping, safety, dan validation report.

Tidak ada migration, enum, relationship, schema, mass-assignment, route, controller, policy, atau frontend yang diubah.

## B. Repository state

| Item | Kondisi |
|---|---|
| Active branch | `feature/backend-foundation` |
| Starting commit | `bc5db0ee1ed0acf42eb28ce5a3525e145d65b94a` (B7) |
| Initial working tree | hanya `M docs/prompts/p8.md` (perubahan pengguna, dipertahankan) |
| Commit/push/merge | tidak dilakukan |
| Existing factory | `UserFactory` dipertahankan, ditambah states `buyer/publisher/admin/inactive/suspended` |
| New factories | 24 model factory + trait `Concerns/ResolvesFactoryParents` |
| Modified models | 24 model: native `HasFactory` + PHPDoc enum pada `Order`; tidak ada perubahan relationship/fillable/casts |
| Modified seeder | `DatabaseSeeder` tetap no-op dengan dokumentasi |
| New seeders | `DevelopmentSeeder` + 10 domain seeder + 3 support class + 1 trait |
| New config | `config/development-data.php`; `.env.example` mendapat placeholder kosong |
| Tests added | 7 file + 1 trait (70 tests) |
| Documentation | `docs/backend/development-data/01–10` + handoff ini |
| Migrations | konten tidak berubah (dibuktikan dengan blob hash dan `git diff --numstat` kosong) |

### File baru utama

```text
config/development-data.php
database/factories/*.php (24) + Concerns/ResolvesFactoryParents.php
database/seeders/DevelopmentSeeder.php
database/seeders/Development/*.php (10)
database/seeders/Development/Concerns/ResolvesDevelopmentRecords.php
database/seeders/Development/Support/{DevelopmentData,DevelopmentDataGuard,DevelopmentDataConflict}.php
tests/Feature/Factories/ModelFactoriesTest.php
tests/Feature/Seeders/{DevelopmentSeederTest,DevelopmentSeederSafetyTest,CommerceDatasetTest,LibraryDatasetTest,FinanceDatasetTest,PicScenarioTest}.php
tests/Feature/Seeders/Concerns/SeedsDevelopmentData.php
docs/backend/development-data/*.md (11)
```

## C. Canonical seeding architecture

```bash
php artisan db:seed --class=DevelopmentSeeder
```

Preconditions:

```dotenv
DEVELOPMENT_SEED_PASSWORD=<local-only, >= 12 chars>
DEVELOPMENT_SEED_ALLOWED_DATABASES=ikapi_marketplace
```

`ikapi_marketplace_test` is accepted automatically. Local host only. Production and shared staging are rejected before any write. Default `php artisan db:seed` creates nothing.

Execution order:

1. Identity → 2. Publisher → 3. Catalog → 4. Cart → 5. Commerce → 6. Library → 7. Finance → 8. Reviews/moderation → 9. Content → 10. Admin audit.

One transaction at the entry point; a failure rolls back connected commerce/library/finance records together. Reruns reuse stable identifiers, create missing records, preserve developer modifications and never reset passwords unless `DEVELOPMENT_SEED_RESET_CREDENTIALS=true` is set explicitly. Full behavior: `03-seeder-reference.md` and `09-seeder-safety-and-repeatability.md`.

## D. Development account inventory

| Identifier | Role | Status | Publisher approval | Intended use |
|---|---|---|---|---|
| `admin@example.test` | admin | active | — | moderation, approvals, withdrawals, audit |
| `buyer.a@example.test` | buyer | active | — | main buyer: 4 owned books, 8 orders, reviews/bookmarks |
| `buyer.b@example.test` | buyer | active | — | cross-buyer ownership, own paid orders |
| `buyer.empty@example.test` | buyer | active | — | empty cart/library/history |
| `buyer.inactive@example.test` | buyer | inactive | — | login denial |
| `buyer.suspended@example.test` | buyer | suspended | — | suspension handling |
| `buyer.unverified@example.test` | buyer | active | — | `email_verified_at = null` |
| `publisher.a@example.test` | publisher | active | approved `kiblat-buku-utama` | books, bank, earnings, withdrawals |
| `publisher.b@example.test` | publisher | active | approved `upi-press` | cross-publisher isolation |
| `publisher.c@example.test` | publisher | active | approved `itb-press` | under-review/rejected withdrawal |
| `publisher.d@example.test` | publisher | active | approved `geger-sunten` | no sales/withdrawal history |
| `publisher.pending@example.test` | publisher | active | pending `angkasa-bandung` | status page, denied portal |
| `publisher.rejected@example.test` | publisher | active | rejected `pustaka-pelangi` | rejection lifecycle |

Credential initialization: set `DEVELOPMENT_SEED_PASSWORD` locally, run the seeder once, log in through `POST /masuk` (admin uses `portal=admin`). No password is committed or printed. Login success/pending redirect/inactive denial are verified by tests.

## E. Commerce scenario inventory (branch `ghazy`)

| Reference | Buyer | Order | Payment(s) | Items | Entitlement | Earning |
|---|---|---|---|---|---|---|
| `DEV-ORD-0001` | A | awaiting_payment | `DEV-PAY-0001` pending (+24h) | Manajemen Keuangan UMKM 49.000 | none | none |
| `DEV-ORD-0002` | A | paid | `DEV-PAY-0002` paid | Laskar 45.000 | yes | withdrawn |
| `DEV-ORD-0003` | A | awaiting_payment | `DEV-PAY-0003` failed | Antologi Puisi 38.000 | none | none |
| `DEV-ORD-0004` | A | expired | `DEV-PAY-0004` expired | Filsafat 42.000 | none | none |
| `DEV-ORD-0005` | A | cancelled | `DEV-PAY-0005` cancelled | Kamus Sunda 48.000 | none | none |
| `DEV-ORD-0006` | A | awaiting_payment | `DEV-PAY-0006` failed, `DEV-PAY-0007` expired, `DEV-PAY-0008` pending (+2h) | Metodologi 56.000 | none | none |
| `DEV-ORD-0007` | A | paid | `DEV-PAY-0009` paid | Jejak Sejarah 42.000 (current 52.000) + Pendidikan Karakter 58.000 | 2 | 2 reserved |
| `DEV-ORD-0008` | B | paid | `DEV-PAY-0010` paid | Bumi Parahyangan 74.000 | yes | reserved |
| `DEV-ORD-0009` | A | paid | `DEV-PAY-0011` paid | Wirausaha 62.000 | yes | available |
| `DEV-ORD-0010` | B | paid | `DEV-PAY-0012` paid | Laskar 45.000 | yes | available |

Carts: Buyer A = 2 items across Kiblat + ITB; Buyer B = 1 UPI item; Buyer C = empty cart.

**Synthetic payment warning:** `DEV-PAY-*` are synthetic references. No Midtrans transaction, Snap token, gateway transaction id, signature or settlement exists. The single `payment_notifications` row has `signature_verified=false` and `processing_result='seeded'`. Seeded paid state is for invoice/library/finance testing only and is not a production payment-success shortcut. Normal application runtime must never auto-reconcile these records with Midtrans.

Payment deadlines are relative to first creation and preserved on rerun. Fulfillment/repayment logic remains Ghazy's implementation work.

## F. Instructions for B9

- Do not create a second development dataset. Use these records and identifiers.
- Fixture mapping and identity strategy: `08-frontend-fixture-mapping.md`.
- Pages that can begin database-backed reads now: catalog list/detail/preview data (`books`, `categories`, `publisher_profiles`), buyer identity/profile (`Auth::user()` + `buyer_profiles`), purchase history/invoice data (`orders`, `order_items`, `payments`), library/progress/bookmarks, reviews/replies, publisher finance/books/orders, admin queue/reports/withdrawals, agenda/news.
- Must stay demo/fixture-only until the owning PIC implements them: community pages (no schema), reader/preview file content (no protected delivery), chatbot/help content, viewing history (deferred).
- Auth compatibility: buyer/publisher/admin already use the real session; use `$request->user()` and existing middleware. Do not reintroduce demo session checks.
- Empty states: `buyer.empty@example.test`, Geger Sunten, draft/taken-down books, unread book, empty community.
- Never treat localStorage/fixtures and database as authoritative for the same screen at the same time.
- Do not delete fixtures/localStorage in B8. Removal belongs to B9 and the responsible PIC after parity passes.
- Reader route is still fixture-rendered; `readBook` gate is the authorization contract to wire.

## G. Instructions for B10

Required database configuration: MySQL local, `ikapi_marketplace`, migrations through `2026_11_29_100026`.

Exact commands:

```bash
php artisan migrate
# add to .env (never commit):
# DEVELOPMENT_SEED_PASSWORD=<local-only>
# DEVELOPMENT_SEED_ALLOWED_DATABASES=ikapi_marketplace
php artisan db:seed --class=DevelopmentSeeder
```

Expected output: per-table counts (13 users, 16 books, 10 orders, 6 entitlements, 6 earnings, 5 withdrawals, …) and “Development dataset is ready on database [ikapi_marketplace]”.

Verification:

```bash
php artisan db:show
php artisan migrate:status
php artisan tinker --execute="echo App\\Models\\User::where('email','buyer.a@example.test')->count();"
```

Rerun safety, troubleshooting and recovery: `09-seeder-safety-and-repeatability.md`. Setup scripts must not run development seeding by default, must not require Docker, and must not commit credentials. `composer setup` currently runs `migrate --seed`; because `DatabaseSeeder` is empty this stays safe. B10 may add an explicit dev setup step.

## H. Instructions for B11

B11 agent instructions per PIC should point to `05-scenario-catalog.md` and the specific IDs:

- Fadli: ACC-* / BUYER-* / PUB-05/06.
- Ghazy: COM-01..COM-10, CART-01..04/06.
- Falih: CART-*, LIB-01..09, REV-01..05.
- Dimas: PUB-01..06, FIN-01..04, WDR-01..05.
- Devina: ACC-ADMIN, PUB-05/06, paid COM, LIB-01/02.
- Lydia: MOD-01..03, WDR-*, AGD-*, NEWS-*.
- Vayola: CAT-01..04, BOOK-01..16.
- Aprila: paid COM, LIB, WDR, AGD, NEWS.

Do not ask a PIC to build an independent ownership/schema/seeder architecture. Shared data already exists; each PIC consumes it.

## I. Instructions for B12

Run at minimum:

```bash
php artisan test tests/Feature/Factories
php artisan test tests/Feature/Seeders
php artisan test
vendor/bin/phpstan analyse --memory-limit=1G
vendor/bin/pint --test app/Models database/factories database/seeders config/development-data.php tests/Feature/Factories tests/Feature/Seeders
```

Reuse assertions from:

- `ModelFactoriesTest` — factory validity, states, parents, money, no fulfillment.
- `DevelopmentSeederTest` — dataset shape, paid connectivity, rerun, preservation, collisions.
- `DevelopmentSeederSafetyTest` — environment/database/credential guard.
- `CommerceDatasetTest` — amounts, attempts, status alignment.
- `LibraryDatasetTest` — entitlement provenance and reader ownership.
- `FinanceDatasetTest` — earning/reservation/withdrawal reconciliation.
- `PicScenarioTest` — real login and policy isolation.

Outstanding runtime verification remains: browser-level QA, actual Midtrans sandbox, protected file delivery, and any feature built by a PIC.

## J. Independent development readiness

| PIC | Data dependency | Ready for independent feature work? |
|---|---|---|
| Fadli | identities, profiles, publisher approval | yes |
| Ghazy | carts, books, orders, payments, retry/expiry, entitlements/earnings | yes for checkout/payment implementation; final integration needs provider contract |
| Falih | carts, entitlements, progress, bookmarks, reviews | yes; protected reader delivery still needs implementation |
| Dimas | publishers, bank accounts, books, earnings, withdrawals | yes; finance values blocked where D-12/D-13/D-18 apply |
| Devina | admin, pending/rejected publisher, paid orders/invoices, entitlements | yes; refund/revoke blocked (D-17) |
| Lydia | moderation, withdrawals, events, news | yes; community blocked by schema |
| Vayola | catalog/categories/publishers/statuses | yes |
| Aprila | purchase history, library, withdrawals, content | yes |

## K. Open issues

| Category | Item |
|---|---|
| Missing models/tables | Community, members, topics, replies (B2 D-29); viewing history (D-30); event registration (D-31); reading preferences (G-09) |
| Unresolved business rules | Platform fee (D-12), withdrawal minimum/schedule (D-13), proof uploader (D-14), refund/revocation (D-17), earning availability (D-18) |
| Unavailable assets | No protected e-book files or preview files; `file_path`/`preview_path` null; cover files exist |
| Deferred scenarios | CART-05 (negative test only), CART-07 (no column), LIB-10 (no revocation), community suite |
| Runtime limitations | No browser QA / Midtrans sandbox / payout executed (out of scope) |
| Notification provenance | One synthetic notification, signature unverified; not a webhook |

## L. Readiness status

**`READY FOR B9 WITH NON-BLOCKING OPEN QUESTIONS`**

Evidence: 70 B8 tests (factory/seeder/dataset/safety/auth) pass on MySQL; full regression suite passes; PHPStan level 7 and Pint pass on B8 paths; the development seeder ran twice on the local development database with identical counts and reconciled finance totals. The remaining questions concern unapproved business values and domains whose schema does not exist; they do not block B9 from consuming the supported dataset.

Do not start B9 automatically.
