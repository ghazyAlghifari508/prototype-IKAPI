# B4 / 02 — Migration Implementation Manifest

26 migration baru + 3 migration framework yang dipertahankan. Status implementasi: **source created, static check passed, executed on MySQL** (lihat `04-migration-validation-report.md`).

Referensi schema: B2 `03-schema-design.md`, `04-data-dictionary.md`, `05-relationships-and-constraints.md`.

---

## 1. Manifest

| # | Migration file | Responsibility | Tables affected | Approved design ref | Depends on | Constraints/rollback | Status |
|---|---|---|---|---|---|---|---|
| — | `0001_01_01_000000_create_users_table` | Framework: users, password reset, sessions | 3 tables | retained | — | **Retain** (tidak diubah) | Existing |
| — | `0001_01_01_000001_create_cache_table` | Framework cache | `cache`, `cache_locks` | retained | — | Retain | Existing |
| — | `0001_01_01_000002_create_jobs_table` | Framework queue | `jobs`, `job_batches`, `failed_jobs` | retained | — | Retain | Existing |
| 1 | `2026_11_29_100001_add_role_and_status_to_users_table` | Additive identity columns | `users` | B2 §1.1; B3 C-01 | framework users | `+role`, `+status`, 2 index; down drops index+columns | Implemented |
| 2 | `..._100002_create_buyer_profiles_table` | Profil pembeli | `buyer_profiles` | B2 §1.2 | users | FK user CASCADE, UQ(user_id); down drop table | Implemented |
| 3 | `..._100003_create_publisher_profiles_table` | Profil + status penerbit | `publisher_profiles` | B2 §2.1 | users | FK RESTRICT, UQ(user_id), UQ(slug), IX status/member; down drop | Implemented |
| 4 | `..._100004_create_publisher_verifications_table` | Histori approval | `publisher_verifications` | B2 §2.2 | publisher_profiles, users | FK publisher CASCADE, admin RESTRICT; down drop | Implemented |
| 5 | `..._100005_create_publisher_bank_accounts_table` | Rekening (ciphertext di app) | `publisher_bank_accounts` | B2 §2.3 | publisher_profiles | FK RESTRICT; down drop | Implemented |
| 6 | `..._100006_create_categories_table` | Taksonomi | `categories` | B2 §3.1 | — | UQ name/slug; down drop | Implemented |
| 7 | `..._100007_create_books_table` | Buku + aset path | `books` | B2 §3.2 | publisher_profiles | FK RESTRICT, UQ slug, 2 IX, FULLTEXT, CHECK diskon; down drop | Implemented |
| 8 | `..._100008_create_book_categories_table` | Pivot kategori | `book_categories` | B2 §3.3 | books, categories | UQ(book,category), FK cascade/restrict, IX; down drop | Implemented |
| 9 | `..._100009_create_carts_table` | Keranjang aktif | `carts` | B2 §4.1 | users | UQ(user_id), FK CASCADE; down drop | Implemented |
| 10 | `..._100010_create_cart_items_table` | Item keranjang | `cart_items` | B2 §4.2 | carts, books | UQ(cart,book), FK, IX book; down drop | Implemented |
| 11 | `..._100011_create_orders_table` | Header order | `orders` | B2 §5.1 | users | UQ reference, FK RESTRICT, 2 IX; down drop | Implemented |
| 12 | `..._100012_create_order_items_table` | Snapshot item | `order_items` | B2 §5.2 | orders, books, publisher_profiles | UQ(order,book), 3 FK RESTRICT, IX, CHECK qty; down drop | Implemented |
| 13 | `..._100013_create_payments_table` | Attempt pembayaran | `payments` | B2 §6.1 | orders | UQ merchant_ref, FK RESTRICT, 3 IX, CHECK amount; down drop | Implemented |
| 14 | `..._100014_create_payment_notifications_table` | Callback + dedupe | `payment_notifications` | B2 §6.2 | payments (nullable) | UQ payload_hash, FK RESTRICT, IX; down drop | Implemented |
| 15 | `..._100015_create_book_entitlements_table` | Hak baca | `book_entitlements` | B2 §7.1 | users, books, order_items | UQ(user,book), 3 FK RESTRICT, IX; down drop | Implemented |
| 16 | `..._100016_create_reading_progress_table` | Progres baca | `reading_progress` | B2 §7.2 | users, books | UQ(user,book), FK, IX, CHECK persen; down drop | Implemented |
| 17 | `..._100017_create_bookmarks_table` | Bookmark | `bookmarks` | B2 §7.3 | users, books | UQ(user,book,position); down drop | Implemented |
| 18 | `..._100018_create_reviews_table` | Ulasan | `reviews` | B2 §8.1 | users, books, order_items | UQ(user,book), 2 IX, CHECK rating; down drop | Implemented |
| 19 | `..._100019_create_review_replies_table` | Balasan penerbit | `review_replies` | B2 §8.2 | reviews, publisher_profiles | UQ(review_id), FK cascade/restrict; down drop | Implemented |
| 20 | `..._100020_create_content_reports_table` | Laporan konten | `content_reports` | B2 §8.3 | users | 2 FK RESTRICT, IX target/status; down drop | Implemented |
| 21 | `..._100021_create_admin_audit_logs_table` | Audit admin | `admin_audit_logs` | B2 §8.4 | users | FK RESTRICT, 2 IX; down drop | Implemented |
| 22 | `..._100022_create_withdrawals_table` | Pengajuan pencairan | `withdrawals` | B2 §9.2 | publisher_profiles, users | FK, 2 IX; down drop | Implemented |
| 23 | `..._100023_create_publisher_earnings_table` | Pendapatan per item | `publisher_earnings` | B2 §9.1 | publisher_profiles, order_items, withdrawals | UQ order_item, FK RESTRICT, 2 IX, CHECK net; down drop | Implemented |
| 24 | `..._100024_create_withdrawal_status_histories_table` | Histori pencairan | `withdrawal_status_histories` | B2 §9.3 | withdrawals, users | FK cascade/restrict, IX; down drop | Implemented |
| 25 | `..._100025_create_events_table` | Agenda | `events` | B2 §10.1 | users | UQ slug, FK, IX, CHECK jadwal; down drop | Implemented |
| 26 | `..._100026_create_news_articles_table` | Berita | `news_articles` | B2 §10.2 | users | UQ slug, FK, IX; down drop | Implemented |

---

## 2. Tabel yang **tidak** diimplementasikan

| Tabel | Status B2 | Alasan tidak dibuat di B4 |
|---|---|---|
| `reading_preferences` | Provisional (G-09) | Tidak ada UC/PIC; menunggu keputusan |
| `reading_preference_categories` | Provisional | Bergantung pada tabel di atas |
| `communities` | Provisional/blocked (G-01) | Tidak ada PIC resmi |
| `community_members` | Provisional/blocked | Bergantung pada `communities` |
| `community_topics` | Provisional/blocked | Bergantung pada `communities` |
| `community_replies` | Provisional/blocked | Bergantung pada `community_topics` |
| `book_view_histories` | Deferred (G-05) | Fitur dihapus dari prototype; UC-27 belum jelas |
| `event_registrations` | Deferred (BR-43) | Tidak ada UC/aturan |
| Tabel notifikasi email | Deferred (G-11) | Memakai queue/mail Laravel; tanpa tabel |

Tidak ada placeholder/NULLable FK yang dibuat untuk "menyelamatkan" urutan migration.

---

## 3. Urutan dependency aktual

```text
framework (users, sessions, …)
  → users.role/status
  → buyer_profiles
  → publisher_profiles → publisher_verifications → publisher_bank_accounts
  → categories → books → book_categories
  → carts → cart_items
  → orders → order_items
  → payments → payment_notifications
  → book_entitlements, reading_progress, bookmarks
  → reviews → review_replies
  → content_reports, admin_audit_logs
  → withdrawals → publisher_earnings → withdrawal_status_histories
  → events, news_articles
```

`withdrawals` sengaja dibuat sebelum `publisher_earnings` karena earning memiliki FK `withdrawal_id`. Bukan siklus.

---

## 4. Rollback

Setiap migration memiliki `down()` yang membalik perubahan: drop tabel anak lebih dulu (urutan reverse timestamp), dan `add_role_and_status` menghapus index lalu kolom. Rollback 26 migration diuji pada DB test; framework tetap utuh (laporan validasi §4).