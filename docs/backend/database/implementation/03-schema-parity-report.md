# B4 / 03 — Schema Parity Report

Perbandingan **approved design (B2)** vs **implementasi migration** vs **physical MySQL schema** (dev: `ikapi_marketplace`, 2026-11-29). Semua angka dari `information_schema`; bukan dari membaca file migration saja.

---

## 1. Ringkasan angka

| Item | Approved (B2) | Deferred/blocked | Implemented | Actual MySQL |
|---|---|---|---|---|
| Business tables | 31 | 6 (reading prefs ×2, community ×4) | **25** | **25** |
| Framework tables | 8 | 0 | 8 | 8 (+`migrations`) |
| Foreign keys | 52 | 11 | **41** | **41** |
| Unique constraints (business) | 26 constraint* | 4 | **22** | **22** |
| CHECK constraints | 6 (+1 opsional I-10) | 0 | **7** | **7** |
| Explicit indexes (business, non-unique) | sesuai register 06 | — | **34** | **34** |
| FULLTEXT | 1 | 0 | **1** | **1** |
| FLOAT/DOUBLE/DECIMAL | 0 | — | **0** | **0** |
| Engine/collation | InnoDB / utf8mb4_unicode_ci | — | sama | **sama untuk 34 tabel** |

\* B2 `05` §2 menampilkan **25 baris**; satu baris memuat dua constraint (`categories.name` + `categories.slug`), sehingga himpunan constraint = **26**. Rincian: 22 implemented + 4 deferred (reading_preferences.user_id, reading_preference_categories pair, communities.slug, community_members pair). Tidak ada perubahan schema.

FK: 41 = 52 − 11 deferred (reading_preferences 3, community 8). Rincian arah/delete behavior sama dengan B2 `05` §1.

---

## 2. Parity per tabel

| Table | Approved | Actual schema | Differences | Result |
|---|---|---|---|---|
| `users` (+role,status) | B2 §1.1 | 10 kolom; role/status `varchar(20)` default `buyer`/`active`; 2 index | Tidak ada | **MATCH** |
| `buyer_profiles` | B2 §1.2 | id, user_id UQ/FK CASCADE, phone, avatar_path, address, timestamps | Tidak ada | MATCH |
| `publisher_profiles` | B2 §2.1 | id, user_id UQ/RESTRICT, slug UQ, status default pending, IX | Tidak ada | MATCH |
| `publisher_verifications` | B2 §2.2 | id, publisher CASCADE, decision, reason, reviewer RESTRICT, reviewed_at | Tidak ada | MATCH |
| `publisher_bank_accounts` | B2 §2.3 | id, publisher RESTRICT, bank/account/account_holder varchar(255), is_primary, verified_at | Tidak ada | MATCH |
| `categories` | B2 §3.1 | UQ name, UQ slug | Tidak ada | MATCH |
| `books` | B2 §3.2 | price `int unsigned`, discount `tinyint unsigned`, status default draft, 2 IX + FULLTEXT, CHECK diskon | Check ditambahkan sesuai B2 §3.2 (approved) | MATCH |
| `book_categories` | B2 §3.3 | UQ(book,category), is_primary, FK cascade/restrict, IX | Tidak ada | MATCH |
| `carts` | B2 §4.1 | UQ(user_id), CASCADE | Tidak ada | MATCH |
| `cart_items` | B2 §4.2 | UQ(cart,book), quantity default 1, IX book | Tidak ada | MATCH |
| `orders` | B2 §5.1 | reference UQ, buyer RESTRICT, 3 nilai uang int unsigned, status default awaiting_payment, 2 IX | Tidak ada | MATCH |
| `order_items` | B2 §5.2 | UQ(order,book), publisher RESTRICT, snapshot, fee/earning nullable, CHECK qty | Tidak ada | MATCH |
| `payments` | B2 §6.1 | merchant_reference UQ, amount int unsigned, status default pending, CHECK amount>0, 3 IX | Tidak ada | MATCH |
| `payment_notifications` | B2 §6.2 | payload_hash char(64) UQ, payment_id nullable RESTRICT, 2 IX | Tidak ada | MATCH |
| `book_entitlements` | B2 §7.1 | UQ(user,book), order_item nullable, status default active, IX | Tidak ada | MATCH |
| `reading_progress` | B2 §7.2 | UQ(user,book), position varchar(100), CHECK persen | Tidak ada | MATCH |
| `bookmarks` | B2 §7.3 | UQ(user,book,position) | Tidak ada | MATCH |
| `reviews` | B2 §8.1 | UQ(user,book), rating tinyint unsigned, CHECK 1–5, 2 IX | Bentuk rating masih 1 dimensi (D-11 pending) — sama dengan desain saat ini | MATCH (provisional value) |
| `review_replies` | B2 §8.2 | UQ(review_id), CASCADE | Tidak ada | MATCH |
| `content_reports` | B2 §8.3 | target polymorphic tanpa FK, 2 IX | Tidak ada | MATCH |
| `admin_audit_logs` | B2 §8.4 | meta JSON nullable, 2 IX | Tidak ada | MATCH |
| `withdrawals` | B2 §9.2 | amount int unsigned, snapshot bank varchar(255), status default requested, 2 IX | Tidak ada | MATCH |
| `publisher_earnings` | B2 §9.1 | UQ(order_item), net/gross/fee int unsigned, withdrawal nullable, 2 IX, **CHECK net=gross−fee** | Check tambahan bersumber B2 `07` I-10 (approved-opsional) | **APPROVED TECHNICAL ADJUSTMENT** |
| `withdrawal_status_histories` | B2 §9.3 | CASCADE withdrawal, actor RESTRICT, IX | Tidak ada | MATCH |
| `events` | B2 §10.1 | UQ slug, CHECK jadwal, IX | Tidak ada | MATCH |
| `news_articles` | B2 §10.2 | UQ slug, IX | Tidak ada | MATCH |

Framework: `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs` **tidak diubah** (MATCH = retained).

---

## 3. Keputusan implementasi yang perlu dicatat

| # | Item | Keputusan | Alasan | Dampak |
|---|---|---|---|---|
| 1 | `users.role/status` dibuat meski D-01 masih `Proposed` | Diimplementasikan dengan default aman (`buyer`/`active`) | B3 menyatakan identity siap dengan asumsi D-01; tanpa kolom ini B4–B7 tidak bisa jalan | Tidak menaikkan privilege; dapat ditambah `roles` table bila multi-role dipilih |
| 2 | CHECK `publisher_earnings.net_amount` | Ditambahkan | B2 `07` I-10 menyatakan `net = gross − fee` dan CHECK opsional | Insert earning yang salah ditolak DB |
| 3 | `created_at` nullable pada `payment_notifications`, `bookmarks`, `withdrawal_status_histories`, `admin_audit_logs`, `sessions` (existing) | Nullable timestamp | Mengikuti desain B2 (hanya `created_at`, tanpa updated_at); Laravel mengisi otomatis | Tidak ada data hilang |
| 4 | Idempotency checkout (CP-01) | **Tidak** menambah kolom/tabel | Requires approval (B3 CP-01) | C-09 sementara memakai key sesi; perubahan schema nanti = additive |
| 5 | Deferred tables | Tidak dibuat | Tidak ada keputusan bisnis | B4/B5 tidak memblokir domain lain |
| 6 | `payment_notifications` mapping field gateway | Tetap generik | D-09: verifikasi field Midtrans di implementasi | Tidak ada nama field gateway yang dikarang |

---

## 4. Kesimpulan

**Tidak ada IMPLEMENTATION MISMATCH.** Satu penyesuaian teknis yang disetujui secara dokumen (check earnings), satu asumsi yang didokumentasikan (role/status), dan seluruh tabel provisional/deferred tidak dibuat. Schema physical = approved design untuk 25 tabel final.