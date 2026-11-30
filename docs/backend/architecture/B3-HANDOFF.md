# B3 HANDOFF — Entry Point untuk B4–B12 & PIC

Branch: `feature/backend-foundation`. Baseline: B1 `docs/backend/audit/`, B2 `docs/backend/database/` (commit `b9ad800f`), B3 `docs/backend/architecture/` (dokumen ini, belum commit).
Fase B3 = design-only: tidak ada kode eksekutabel yang dibuat.

---

## A. Architecture summary

Modular monolith Laravel + Blade, satu database, JSON terbatas untuk interaksi dinamis. Controller per domain (bertahap), FormRequest + Policy untuk input/otorisasi, dan **7 service/action** (+ interface PaymentGateway, fake gateway, audit helper) hanya untuk alur kritis: checkout, payment initiate/handle-notification, fulfillment finalization, entitlement grant, earnings record, withdrawal workflow, audit logger. Tidak ada repository/DTO/event bus; satu-satunya PHP interface adalah `PaymentGateway` (fake vs Midtrans).

---

## B. B1 & B2 compatibility

- URL & nama route existing dipertahankan (B1 `04`).
- Nama tabel/kolom/status persis B2 (`04-data-dictionary`, `07-state-machines`).
- Uang integer rupiah; entitlement tunggal; invoice derived; earnings per order item.
- PIC resmi tidak berubah; domain yang belum punya PIC tetap ditandai.

---

## C. Domain boundaries

12 domain (doc 02): Identity (Fadli), Buyer Account (Fadli), Publisher (Dimas/Devina), Catalog (Dimas/Vayola/Lydia), Cart (Falih), Orders (Ghazy), Payment (Ghazy), Library/Reader (Devina/Falih), Reviews/Moderation (Falih/Dimas/Lydia), Finance (Dimas/Lydia), Content (Lydia), Community (**unassigned**).

---

## D. Shared contract inventory

| ID | Contract | Provider | Consumer | Status | Phase | Validasi |
|---|---|---|---|---|---|---|
| C-01 | CurrentIdentity | Fadli | semua | Final | B6 | auth/status |
| C-02 | BuyerProfile | Fadli | — | Final | PIC | ownership |
| C-03 | PublisherProfileAndApproval | Dimas/Devina | D4/D10 | Final | PIC | approval+history |
| C-04 | CatalogQuery | Vayola/Dimas | D5/D6/D8/D9 | Final | PIC | harga server |
| C-05 | PublisherBookManagement | Dimas | — | Final | PIC | ownership |
| C-06 | CatalogModeration | Lydia | C-04 | Final | PIC | audit |
| C-07 | CartOperations | Falih | D6 | Final | PIC | ownership |
| C-08 | PurchasableCartQuery | Falih | Ghazy | Final | PIC | harga server |
| C-09 | CreateOrderFromCart | Ghazy | D7/D8/D10 | Final | PIC | transaksi/snapshot |
| C-10 | PaymentInitiation | Ghazy | D6 | Final (field provisional) | PIC | fake gateway |
| C-11 | PaymentNotificationVerification | Ghazy | C-12 | Final (field provisional) | PIC | dedupe/signature |
| C-12 | FinalizeVerifiedPayment | Ghazy | D8/D10 | Final | PIC | atomik/idempoten |
| C-13 | EntitlementAccess | Devina | Ghazy/Falih | Final | PIC | security |
| C-14 | ReadingState | Falih | — | Final | PIC | entitlement |
| C-15 | OrderHistoryQuery | Ghazy | Aprila/Devina | Final | PIC | IDOR |
| C-16 | InvoiceDataQuery | Ghazy+Devina | Dimas | Final | PIC | eligibility |
| C-17 | SalesQuery & EarningsRecord | Dimas | Ghazy/Lydia/Aprila | Final | PIC | unique earning |
| C-18 | WithdrawalWorkflow | Dimas/Lydia | Aprila | Final (nilai pending) | PIC | concurrency |
| C-19 | ReviewOperations | Falih | Vayola/Dimas/Lydia | Final (rating provisional) | PIC | entitlement |
| C-20 | ReviewReplyOperations | Dimas | Falih | Final | PIC | ownership |
| C-21 | ContentModeration | Lydia | C-19/C-06 | Final | PIC | audit |
| C-22 | LiteracyContentQuery | Lydia | Aprila | Final | PIC | status |
| C-23 | CommunityCapability | **unassigned** | — | **Blocked** | Deferred | — |
| C-24 | AccountStatusPropagation | Devina/Fadli | semua | Final (efek login pending) | B7 | security |
| C-25 | AdminAuditTrail | Devina/Lydia | admin | Final | B7/PIC | no sensitive data |

---

## E. Critical cross-domain contracts

1. **C-01** identity tunggal dari session (bukan localStorage).
2. **C-08 → C-09**: checkout hanya lewat cart tervalidasi + harga server.
3. **C-09**: satu transaksi order + snapshot; idempotency key (CP-01).
4. **C-10/C-11**: external call di luar transaksi; callback diverifikasi & dedupe.
5. **C-12**: satu-satunya finalisasi; memanggil C-13 & C-17A di dalam transaksi.
6. **C-13**: akses reader hanya lewat entitlement aktif.
7. **C-17A/C-18**: earning unik per item; reservation & state machine tunggal.
8. **C-15/C-16**: riwayat & invoice dari data transaksi, tanpa tabel duplikat.

---

## F. Code ownership summary

- **Foundation-owned:** migrations, seeders, models inti, enums, config, middleware, policy dasar, route bootstrap, layouts/components, `app.js`, `demo/state.js`, lockfiles.
- **Domain-owned:** controller/service/permission per PIC (doc 05).
- **Coordinated:** `cart.blade.php` + `cart.js` (Falih+Ghazy) → dipisah B9; `User.php`, `Book.php`, `Order.php` (B5 dulu); `routes/web.php` (B9).
- **Read-only:** `docs/design/prototype-copy/**`.
- **Blocked:** community files (no owner).

---

## G. Frontend transition

Ganti per fitur: fondasi → integrasi PIC → UI baca server → hapus state demo → validasi (doc 07). Tidak ada fallback dummy-success. Pemetaan fitur→dependency→kondisi hapus ada di doc 07 §3. Session demo, payment demo, localStorage tidak boleh menjadi sumber otorisasi/status.

---

## H. Instructions for B4 (migration)

1. Ikuti urutan B2 `10` (34 langkah; `withdrawals` sebelum `publisher_earnings`).
2. Pertahankan 8 tabel framework; `users.role/status` additive.
3. Terapkan 52 FK, 25 unique, 6 CHECK, 67 index.
4. Jangan buat tabel deferred: `book_view_histories`, `event_registrations`, notifikasi email; tunda komunitas sampai G-01.
5. Nilai fee/earning `NULL`/0 sampai D-12.
6. **CP-01** (idempotency key) perlu keputusan sebelum C-09 final; jika disetujui, tambah kolom/unique pada migrasi order.
7. MySQL lokal: `ikapi_marketplace`, test `ikapi_marketplace_test`; `RefreshDatabase` di B12.
8. Rollback urutan terbalik; tanpa `FOREIGN_KEY_CHECKS=0`.

---

## I. Instructions for B5–B12

| Fase | Fokus | Rujukan |
|---|---|---|
| B5 | 31 model bisnis + relasi + cast + enum status | B2 `04`/`05`; doc 13 |
| B6 | auth (guard, hash, reset, verify), session, logout | C-01/C-24 |
| B7 | middleware (`auth`,`active`,`role:publisher/admin`,`publisher.approved`) + policy ownership | doc 04/05; C-13 |
| B8 | seeder/factory skenario B2 `11`; akun dev | doc 10 |
| B9 | route files, controller skeleton, pemisahan cart/payment JS & partial, helper JSON | doc 03/04/07 |
| B10 | README/setup akurat, Node/PHP docs, `.env` | B1 `14` |
| B11 | AGENTS.md + ownership + contract index | doc 05/06 |
| B12 | contract tests (doc 12), baseline integration, fake gateway test | doc 12 |

---

## J. Independent development readiness

Data dependency diselesaikan seed B8; behavior dependency diselesaikan kontrak + implementasi provider (doc 10). Contoh: Devina memakai order paid seed; Ghazy memakai fake gateway & cart seed; Dimas/Lydia memakai earnings/withdrawal seed; Vayola memakai buku seed; Aprila read-only. Integration penuh (C-12 ↔ C-13/C-17) diuji saat provider tersedia (B12).

---

## K. Open decisions & limitations

| ID | Item | Status | Dampak |
|---|---|---|---|
| A-17/G-01 | Owner komunitas | **Blocked** | C-23, 4 tabel |
| A-23/D-11 | Bentuk rating | Requires approval | C-19, kolom reviews |
| A-24/D-12–14 | Fee, minimum, pengunggah bukti | Requires approval | C-17/C-18 nilai/aktor |
| A-22/D-15 | Efek status akun | Requires approval | C-01/C-24 |
| A-25/D-01 | Multi-role | Provisional | C-01, users |
| A-18 | Branch `develop` | Requires approval | distribusi fondasi |
| CP-01 | Idempotency key | Requires approval | C-09, migrasi order |
| A-03/A-04 | Controller/route split | Proposed | B9 |
| — | Verifikasi buku pra-terbit | Tidak ada keputusan | C-05/C-06 |

---

## L. Readiness status

**PARTIALLY READY — SPECIFIC SCHEMA AREAS BLOCKED.**

- Siap untuk B4: 25 tabel final, constraint/index, migration order, contract inti (identity, catalog, cart, orders, payment, library, finance, content).
- Terblokir: komunitas (G-01), rating 4 dimensi (D-11) bila dipilih, idempotency key bila wajib (CP-01), nilai fee/pencairan (D-12–D-14), efek status akun (D-15), multi-role (D-01).
- Blocker tersebut tidak menghalangi B4 membuat tabel inti; tabel/coll terkait ditandai dan ditunda.