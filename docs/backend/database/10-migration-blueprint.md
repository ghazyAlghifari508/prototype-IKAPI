# B2 / 10 — Migration Blueprint

Design-only. **Tidak ada file migration dibuat.** Dokumen ini menetapkan urutan eksekusi untuk B4.

Prinsip: (1) pertahankan 8 tabel framework; (2) tambah kolom `users` secara additive; (3) buat tabel bisnis mengikuti arah foreign key; (4) constraint/index ditambahkan setelah tabel ada bila terjadi ketergantungan; (5) rollback = urutan terbalik.

---

## 1. Rencana urutan

| Seq | Table / schema change | Operation | Depends on | Foreign keys | Responsible phase |
|---|---|---|---|---|---|
| 0 | `users`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs` | **Retain existing** (tidak diubah) | — | — | sudah ada |
| 1 | `users` | **Add columns** `role`, `status` (+ index) | users | — | B4 |
| 2 | `categories` | Create table | — | — | B4 |
| 3 | `buyer_profiles` | Create table | users | user_id → users | B4 |
| 4 | `publisher_profiles` | Create table | users | user_id → users | B4 |
| 5 | `reading_preferences` | Create table (provisional) | users | user_id → users | B4 |
| 6 | `reading_preference_categories` | Create table (provisional) | reading_preferences, categories | pref_id → reading_preferences; category_id → categories | B4 |
| 7 | `publisher_verifications` | Create table | publisher_profiles, users | publisher_profile_id; reviewed_by_user_id | B4 |
| 8 | `publisher_bank_accounts` | Create table | publisher_profiles | publisher_profile_id | B4 |
| 9 | `books` | Create table | publisher_profiles | publisher_profile_id | B4 |
| 10 | `book_categories` | Create table | books, categories | book_id; category_id | B4 |
| 11 | `carts` | Create table | users | user_id | B4 |
| 12 | `cart_items` | Create table | carts, books | cart_id; book_id | B4 |
| 13 | `orders` | Create table | users | buyer_user_id | B4 |
| 14 | `order_items` | Create table | orders, books, publisher_profiles | order_id; book_id; publisher_profile_id | B4 |
| 15 | `payments` | Create table | orders | order_id | B4 |
| 16 | `payment_notifications` | Create table | payments (nullable) | payment_id | B4 |
| 17 | `book_entitlements` | Create table | users, books, order_items | user_id; book_id; order_item_id | B4 |
| 18 | `reading_progress` | Create table | users, books | user_id; book_id | B4 |
| 19 | `bookmarks` | Create table | users, books | user_id; book_id | B4 |
| 20 | `reviews` | Create table | users, books, order_items | user_id; book_id; order_item_id | B4 |
| 21 | `review_replies` | Create table | reviews, publisher_profiles | review_id; publisher_profile_id | B4 |
| 22 | `content_reports` | Create table | users | reporter_user_id; handled_by_user_id | B4 |
| 23 | `admin_audit_logs` | Create table | users | actor_user_id | B4 |
| 24 | `withdrawals` | Create table | publisher_profiles, users | publisher_profile_id; reviewed_by_user_id | B4 |
| 25 | `publisher_earnings` | Create table | publisher_profiles, order_items, withdrawals | publisher_profile_id; order_item_id; withdrawal_id | B4 |
| 26 | `withdrawal_status_histories` | Create table | withdrawals, users | withdrawal_id; actor_user_id | B4 |
| 27 | `events` | Create table | users | created_by_user_id | B4 |
| 28 | `news_articles` | Create table | users | author_user_id | B4 |
| 29 | `communities` | Create table (provisional) | users | created_by_user_id | B4 (setelah G-01) |
| 30 | `community_members` | Create table (provisional) | communities, users | community_id; user_id | B4 (setelah G-01) |
| 31 | `community_topics` | Create table (provisional) | communities, users | community_id; author_user_id | B4 (setelah G-01) |
| 32 | `community_replies` | Create table (provisional) | community_topics, users | topic_id; author_user_id; parent_reply_id | B4 (setelah G-01) |
| 33 | CHECK constraints | Add constraints | tabel terkait | — | B4 |
| 34 | FULLTEXT `books(title,author_name)` | Add index | books | — | B4 |

**Catatan urutan:** `withdrawals` (24) dibuat **sebelum** `publisher_earnings` (25) karena earning mereferensikan withdrawal (FK #38). Ini bukan siklus.

---

## 2. Rollback order

Kebalikan dari urutan: 34 → 1. `DROP TABLE` pada tabel anak lebih dulu (`publisher_earnings`, `withdrawal_status_histories`, `withdrawals`, …), `community_replies` sebelum `community_topics`, dst. Kolom `users.role/status` dihapus terakhir (atau dibiarkan; rollback additive bersifat opsional).

---

## 3. Kebutuhan per jenis database

| Kondisi | Langkah |
|---|---|
| Database fresh (anggota baru) | `php artisan migrate` membuat 8 tabel framework **lalu** semua migration bisnis |
| Database lokal yang sudah ada (9 tabel, 3 migration) | Migration additive: tambah kolom `users`; create tabel bisnis; tidak ada drop |
| Database test (`ikapi_marketplace_test`) | Sama seperti fresh; `RefreshDatabase` di B12 |
| Production | Belum ada; rencana backfill `users.role` untuk akun lama = B4/B10 |

---

## 4. Constraint yang harus diterapkan (ringkas)

- Unique: lihat `05-relationships-and-constraints.md` §2 (25 constraint).
- FK: 52 (doc 05 §1) dengan aksi ON DELETE sesuai tabel.
- CHECK: 6 (doc 05 §3).
- Index: `06-indexing-and-query-plan.md` (67 entri non-PK).

---

## 5. Yang **belum boleh** diimplementasikan di B4

| Item | Alasan | Syarat |
|---|---|---|
| `book_view_histories` | UC-27 tidak jelas (G-05) | Keputusan produk |
| `event_registrations` | BR-43 unresolved | Keputusan produk |
| Tabel notifikasi/email | G-11 | Keputusan B6 |
| Kolom fee bernilai tetap | D-12 | Penetapan fee |
| Refund/revocation fields | D-17 | Keputusan bisnis |
| Tabel komunitas | G-01 | Penetapan PIC |
| 4 dimensi rating | D-11 | Keputusan produk |

B4 **boleh** membuat tabel komunitas secara teknis, tetapi disarankan menunggu G-01 agar tidak mengunci desain untuk PIC yang belum ada.

---

## 6. Risiko migrasi

| Risiko | Mitigasi |
|---|---|
| `users.password` NOT NULL pada backfill | Tidak ada user produksi; fresh install |
| Perubahan tabel framework | Hanya additive (`role`, `status`), default aman untuk baris lama |
| FK gagal karena urutan | Urutan doc ini; `SET FOREIGN_KEY_CHECKS` tidak dipakai |
| Data test basi | `migrate:fresh --seed` untuk lokal (B8) |
| Kolom encrypted (rekening) | Butuh `APP_KEY` stabil; rotasi key = B10 |
| FULLTEXT pada utf8mb4 | Didukung MySQL 8 InnoDB; verifikasi di B4 |