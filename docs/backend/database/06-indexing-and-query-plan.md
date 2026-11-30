# B2 / 06 — Indexing & Query Plan

Design-only. Index dipilih dari **query yang benar-benar dibutuhkan fitur** (B1 `04-frontend-route-inventory.md`, `09-cross-domain-dependencies.md`), bukan dari semua kolom.

---

## 1. Index register

| Table | Indexed columns | Type | Supporting query | Rationale |
|---|---|---|---|---|
| `users` | `email` | UNIQUE | Login, registrasi, reset password | Wajib unik (UC-01/02) |
| `users` | `role` | IX | Filter admin pengguna per peran (UC-40) | Cardinality rendah; tetap membantu filter |
| `users` | `status` | IX | Daftar akun nonaktif (UC-40) | — |
| `buyer_profiles` | `user_id` | UNIQUE | Profil pembeli by akun | 1:1 |
| `publisher_profiles` | `user_id` | UNIQUE | Profil penerbit by akun | 1:1 |
| `publisher_profiles` | `slug` | UNIQUE | URL/profil publik | — |
| `publisher_profiles` | `status` | IX | Antrean verifikasi admin (UC-40) | Filter utama antrean |
| `publisher_profiles` | `ikapi_member_number` | IX | Pencarian anggota saat verifikasi | Opsional, murah |
| `publisher_bank_accounts` | `publisher_profile_id` | IX | Rekening milik penerbit | FK index |
| `categories` | `slug` (UQ), `name` (UQ) | UNIQUE | Navigasi filter | — |
| `books` | `slug` | UNIQUE | Detail buku (UC-06) | Query terpanas halaman publik |
| `books` | (`publisher_profile_id`,`status`) | IX composite | Daftar buku milik penerbit (UC-33) | Filter owner+status |
| `books` | (`status`,`published_at`) | IX composite | Katalog & beranda (UC-04) | `WHERE status='published' ORDER BY published_at DESC` |
| `books` | (`title`,`author_name`) | FULLTEXT | Pencarian buku (UC-05) | Cukup untuk skala katalog; tanpa search engine eksternal |
| `book_categories` | (`category_id`,`book_id`) | IX composite | Filter kategori (UC-21) | Urutan mendukung `WHERE category_id=?` |
| `book_categories` | `book_id` | IX (dari UQ prefix) | Detail buku → kategori | UQ(book_id,category_id) sudah melayani prefix |
| `carts` | `user_id` | UNIQUE | Ambil cart aktif saat checkout | 1 cart/user |
| `cart_items` | (`cart_id`,`book_id`) | UNIQUE | Isi keranjang | — |
| `cart_items` | `book_id` | IX | Cek buku tidak tersedia | — |
| `orders` | `reference` | UNIQUE | Cari order by nomor (invoice/riwayat) | — |
| `orders` | (`buyer_user_id`,`status`,`created_at`) | IX composite | Riwayat pembelian + filter status (UC-17) | `WHERE buyer=? AND status=? ORDER BY created_at DESC` |
| `orders` | (`status`,`payment_expires_at`) | IX composite | Job expire order (UC-14/15) | Scan order pending yang habis |
| `order_items` | (`order_id`,`book_id`) | UNIQUE | Rincian order | — |
| `order_items` | (`publisher_profile_id`,`order_id`) | IX composite | Pesanan masuk penerbit (UC-34) | Filter publisher + join order |
| `order_items` | `book_id` | IX | Laporan per buku | — |
| `payments` | `merchant_reference` | UNIQUE | Lookup callback (UC-13) | Kunci idempotency utama |
| `payments` | (`order_id`,`status`) | IX composite | Status pembayaran order | — |
| `payments` | `gateway_transaction_id` | IX | Rekonsiliasi dengan gateway | Nullable |
| `payments` | (`status`,`expires_at`) | IX composite | Job expire payment attempt | — |
| `payment_notifications` | `payload_hash` | UNIQUE | Dedupe callback (I-05) | Wajib unik |
| `payment_notifications` | `merchant_reference` | IX | Telusuri notifikasi per transaksi | — |
| `payment_notifications` | (`processing_result`,`created_at`) | IX composite | Audit notifikasi gagal | — |
| `book_entitlements` | (`user_id`,`book_id`) | UNIQUE | Cek akses reader (UC-18) | Query otorisasi terpanas |
| `book_entitlements` | (`book_id`,`status`) | IX composite | Siapa pemilik buku (admin) | — |
| `book_entitlements` | `order_item_id` | IX | Telusur entitlement dari transaksi | — |
| `reading_progress` | (`user_id`,`book_id`) | UNIQUE | Resume posisi baca | — |
| `reading_progress` | (`user_id`,`last_read_at`) | IX composite | “Lanjutkan membaca” (UC-23) | Urut aktivitas |
| `bookmarks` | (`user_id`,`book_id`,`position`) | UNIQUE | Daftar bookmark buku | Cegah duplikat |
| `reviews` | (`user_id`,`book_id`) | UNIQUE | Cegah ulasan ganda | — |
| `reviews` | (`book_id`,`status`,`published_at`) | IX composite | Daftar ulasan buku (UC-06/07) | Filter tampil + urut |
| `reviews` | (`status`,`created_at`) | IX composite | Antrean moderasi (UC-42) | — |
| `review_replies` | `review_id` | UNIQUE | Balasan per ulasan | 1:1 |
| `review_replies` | `publisher_profile_id` | IX | Balasan milik penerbit (UC-38) | — |
| `content_reports` | (`target_type`,`target_id`,`status`) | IX composite | Laporan per konten (UC-42) | Polymorphic lookup |
| `content_reports` | (`status`,`created_at`) | IX composite | Antrean laporan | — |
| `content_reports` | `reporter_user_id` | IX | Riwayat pelapor | Rate-limit B7 |
| `admin_audit_logs` | (`actor_user_id`,`created_at`) | IX composite | Audit per admin | — |
| `admin_audit_logs` | (`target_type`,`target_id`) | IX composite | Audit per entitas | — |
| `publisher_earnings` | `order_item_id` | UNIQUE | Cegah earning ganda | I-03 |
| `publisher_earnings` | (`publisher_profile_id`,`status`) | IX composite | Saldo & laporan penjualan (UC-31/34) | Agregasi per status |
| `publisher_earnings` | `withdrawal_id` | IX | Dana per pencairan | — |
| `publisher_earnings` | (`publisher_profile_id`,`available_at`) | IX composite | Laporan per periode (UC-31) | Filter tanggal |
| `withdrawals` | (`publisher_profile_id`,`status`) | IX composite | Riwayat pencairan penerbit (UC-37) | — |
| `withdrawals` | (`status`,`requested_at`) | IX composite | Antrean admin (UC-44) | FIFO antrean |
| `withdrawal_status_histories` | (`withdrawal_id`,`created_at`) | IX composite | Timeline pencairan | — |
| `events` | `slug` | UNIQUE | Detail event (UC-25) | — |
| `events` | (`status`,`starts_at`) | IX composite | Daftar agenda mendatang | Filter+sort |
| `news_articles` | `slug` | UNIQUE | Detail artikel | — |
| `news_articles` | (`status`,`published_at`) | IX composite | Listing berita (UC-25) | — |
| `communities` | `slug` | UNIQUE | Profil komunitas | — |
| `communities` | `status` | IX | Direktori aktif | — |
| `community_members` | (`community_id`,`user_id`) | UNIQUE | Cek keanggotaan | — |
| `community_members` | `user_id` | IX | Komunitas milik user | — |
| `community_topics` | (`community_id`,`status`,`created_at`) | IX composite | Daftar topik ruang diskusi | — |
| `community_topics` | `author_user_id` | IX | Topik milik user | — |
| `community_replies` | (`topic_id`,`created_at`) | IX composite | Balasan berurutan | — |
| `community_replies` | `parent_reply_id` | IX | Anak balasan | Self-FK |

**Jumlah index non-PK:** 67 entri (termasuk unique). Index FK tunggal otomatis dibuat MySQL; entri di atas adalah tambahan yang punya alasan query.

---

## 2. Catatan query plan

1. **Katalog:** `WHERE status='published'` + optional `publisher_profile_id`/kategori + `ORDER BY published_at DESC` → composite `(status,published_at)` dan join `book_categories(category_id,book_id)`.
2. **Pencarian:** FULLTEXT `(title,author_name)` untuk `MATCH ... AGAINST`; jika kebutuhan pencarian berkembang (sinopsis), B4 menambahkan kolom ke index FULLTEXT — bukan search engine baru.
3. **Riwayat pesanan:** composite `(buyer_user_id,status,created_at)` menutup filter status + urut tanggal tanpa filesort.
4. **Pesanan masuk penerbit:** `order_items(publisher_profile_id,order_id)` + join `orders`; filter tanggal dilakukan pada `orders.created_at` — pertimbangkan index tambahan `orders(created_at)` bila laporan jadi berat (B4 evaluasi).
5. **Saldo penerbit:** `publisher_earnings(publisher_profile_id,status)`; agregasi `SUM(net_amount)` per status — tidak perlu tabel saldo (D-09).
6. **Antrean pencairan:** `(status,requested_at)` mendukung FIFO.
7. **Reader:** `book_entitlements(user_id,book_id)` adalah cek otorisasi per request; harus O(1) via unique index.
8. **Callback gateway:** lookup `payments.merchant_reference` (unique) → O(1); dedupe `payment_notifications.payload_hash` (unique) → insert gagal = duplikat.
9. **Komunitas:** `(community_id,status,created_at)` untuk topik; `(topic_id,created_at)` untuk balasan.

---

## 3. Yang sengaja tidak diindeks

- Kolom teks panjang (`description`, `body`) — hanya FULLTEXT bila diperlukan.
- `is_primary`, `is_pinned`-style flag tanpa query dominan.
- `currency` (selalu IDR).
- `gateway_status` (low cardinality; sudah ada `status`).
- Tidak ada index pada `content_reports.target_id` tunggal — composite `(target_type,target_id,status)` lebih tepat.

---

## 4. Batasan

Belum ada data produksi; index ini berbasis query requirement, bukan `EXPLAIN` nyata. B4/B12 wajib memverifikasi dengan `EXPLAIN` pada data seed yang representatif dan menghapus index yang tidak terpakai.