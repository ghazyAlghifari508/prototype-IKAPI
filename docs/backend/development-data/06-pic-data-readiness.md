# B8 / 06 — PIC Data Readiness

Readiness here means **development data is available and structurally valid**. It does not mean the PIC's feature, controller, or cross-domain integration is implemented.

## 1. Readiness matrix

| PIC | Branch | Available scenarios | Required records | Runtime verified | Missing data dependency | Remaining behavior dependency |
|---|---|---|---|---|---|---|
| Fadli | `fadli` (UC-01,02,03,26,28,29) | ACC-ADMIN, BUYER-A/B/EMPTY/INACTIVE/SUSPENDED/UNVERIFIED, PUB-05, PUB-06 | 13 users, 6 buyer profiles, 6 publisher profiles, 5 verifications | yes | none | Registration, password reset, verification workflow, publisher resubmission |
| Ghazy | `ghazy` (UC-11–16) | COM-01…COM-10, CART-01..04/06 | 3 carts/3 items, 10 orders/11 items, 12 payments, 1 notification | yes | none for data | Checkout, Midtrans, webhook, fulfillment transaction |
| Falih | `falih` (UC-07,09,10,18,19,20) | CART-01..04/06, LIB-01..09, REV-01..05 | 12 published books, 6 entitlements, 4 progress rows, 3 bookmarks, 5 reviews | yes | none | Cart CRUD, reader delivery, bookmark CRUD, review CRUD |
| Dimas | `dimas` (UC-30,31,32,33,35,36,38) | PUB-01..06, BOOK ownership, FIN-01..04, WDR-01..05 | 6 publishers, 4 bank accounts, 16 books, 6 earnings, 5 withdrawals, 1 reply | yes | D-12 fee, D-13 minimum, D-18 available timing | Book CRUD/publish, earnings UI, withdrawal request/processing |
| Devina | `devina` (UC-22,23,39,40,41) | ACC-ADMIN, PUB-05/06, COM paid, LIB-01/02 | admin, pending/rejected publishers, 5 paid orders, 6 entitlements | yes | D-17 refund/revocation | Invoice render/PDF, publisher approval, account status operations |
| Lydia | `lydia` (UC-42,43,44,45,46) | MOD-01..03, REV-04, WDR-01..05, AGD-01..05, NEWS-01..04 | reports, hidden review, taken-down book, withdrawals, events, news | yes | D-13/D-14 withdrawal flow; community schema (D-29) | Moderation actions, withdrawal processing, content CRUD, community moderation |
| Vayola | `vayola` (UC-04,05,06,08,21,27) | CAT-01..04, BOOK-01..16 | 4 categories, 16 books (12 visible), 4 publishers, 3 statuses | yes | D-30 viewing history (deferred) | Catalog/search/filter/detail/preview controllers |
| Aprila | `april` (UC-17,24,25,33,34,37) | COM paid, LIB-01/02, WDR-01..05, AGD-01..05, NEWS-01..04 | 5 paid orders, 6 entitlements, 5 withdrawals, events/news | yes | none for data | Purchase history, library listing, publisher order projection, withdrawal status views |

## 2. What each PIC can start today

- **Fadli** can exercise real login/logout, inactive/suspended denial, profile ownership, and publisher pending/rejected status with persisted accounts.
- **Ghazy** can build checkout from seeded carts and read every order/payment state without waiting for cart CRUD or Midtrans. Paid, failed, expired, cancelled, retry and multi-publisher states already exist.
- **Falih** can render library/reader/progress/bookmarks/reviews from connected records without waiting for Midtrans.
- **Dimas** can build publisher book, earning and withdrawal screens from connected finance data; no fake transaction needs to be created at runtime.
- **Devina** can build invoice/library/admin screens from paid orders and entitlements without a payment gateway.
- **Lydia** can work moderation, withdrawal review, agenda and news; community moderation is blocked by missing schema.
- **Vayola** can build catalog, search, filters, pagination, detail and preview from 16 books across 4 categories/publishers.
- **Aprila** can build purchase history, library and withdrawal status views from canonical data.

## 3. What is not ready

| Item | Status | Reason |
|---|---|---|
| Community data | blocked | No approved community schema/tables and no PIC owner (B2 D-29) |
| Viewing history | deferred | Dropped from requirements (B2 D-30) |
| Event registration | deferred | No UC/schema (B2 D-31) |
| Reading preferences/onboarding persistence | deferred | Provisional, no table (G-09) |
| Refund / entitlement revocation | blocked | D-17 requires approval |
| Platform fee / revenue share values | blocked | D-12 requires approval |
| Withdrawal minimum & schedule | blocked | D-13 requires approval |
| Earning availability timing | blocked | D-18 requires approval |
| Protected e-book file delivery | not implemented | `file_path` / `preview_path` intentionally null; reader is still fixture-rendered |
| Real Midtrans success / webhook | out of scope | B8 seeds synthetic state only |

## 4. Integration boundary

Data availability does not complete behavior dependencies. For example, a seeded paid order does not mean checkout exists, and a seeded `taken_down` book does not mean the publisher take-down endpoint exists. Features remain owned by their PIC and phase.
