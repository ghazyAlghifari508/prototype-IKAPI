# B2 / 03 — Schema Design

Design-only. Semua tabel InnoDB, `utf8mb4`, `utf8mb4_unicode_ci`.

**Inventaris:** 8 tabel framework dipertahankan + **31 tabel bisnis baru** = 39 tabel. 25 final, 6 provisional (`reading_preferences`, `reading_preference_categories`, `communities`, `community_members`, `community_topics`, `community_replies`).

Kolom lengkap ada di `04-data-dictionary.md`; relasi di `05-relationships-and-constraints.md`; index di `06-indexing-and-query-plan.md`.

---

## 1. Domain Identity & Access

### 1.1 `users` — **retain + add columns** — final
- **Purpose:** kredensial & akun semua peran (pembeli, penerbit, admin).
- **PK:** `id` (`BIGINT UNSIGNED`).
- **Kolom baru (additive, B4):** `role` `VARCHAR(20)` default `buyer`; `status` `VARCHAR(20)` default `active`.
- **Constraints:** `UNIQUE(email)`; index `(role)`, `(status)`.
- **Lifecycle:** dibuat saat registrasi; `status` berubah oleh admin (UC-40); tidak dihapus (kebijakan retensi terbuka).
- **Owner:** Auth domain (Fadli). **Consumers:** semua PIC.
- **Status values:** `role` = buyer|publisher|admin; `status` = active|inactive|suspended.

### 1.2 `buyer_profiles` — new — final
- **Purpose:** profil pembeli (telepon, avatar, alamat).
- **PK/FK:** `id`; `user_id` UNIQUE → `users` RESTRICT.
- **Kolom inti:** `phone`, `avatar_path`, `address`.
- **Alasan tabel terpisah:** kolom hanya relevan untuk pembeli; lifecycle mengikuti user tetapi approval/penerbit tidak berlaku (D-02).

### 1.3 `reading_preferences` + `reading_preference_categories` — new — **provisional**
- **Purpose:** hasil onboarding preferensi bacaan (menggantikan `ikapi_reading_prefs_demo`).
- **PK/FK:** `reading_preferences.user_id` UNIQUE; pivot `reading_preference_categories` → `categories`.
- **Provisional karena:** tidak ada UC/PIC (B1 G-09). Schema disiapkan agar tidak perlu migrasi ulang bila diputuskan.

---

## 2. Domain Publisher

### 2.1 `publisher_profiles` — new — final
- **Purpose:** identitas penerbit + status approval.
- **PK/FK:** `user_id` UNIQUE → `users` RESTRICT.
- **Kolom inti:** `publisher_name`, `slug` UNIQUE, `pic_name`, `phone`, `address`, `ikapi_member_number`, `logo_path`, `status`, `approved_at`.
- **Status:** pending|approved|rejected (D-03).

### 2.2 `publisher_verifications` — new — final
- **Purpose:** histori keputusan verifikasi (approve/reject + alasan + pelaku).
- **PK/FK:** `publisher_profile_id` → `publisher_profiles` CASCADE; `reviewed_by_user_id` → `users` RESTRICT.
- **Alasan:** UC-40 menuntut log tindakan admin; status saat ini saja tidak cukup (D-03).

### 2.3 `publisher_bank_accounts` — new — final
- **Purpose:** rekening tujuan pencairan.
- **PK/FK:** `publisher_profile_id` → `publisher_profiles` RESTRICT.
- **Kolom:** `bank_name`, `account_number` (**terenkripsi di application layer**), `account_holder`, `is_primary`, `verified_at`.
- **Privasi:** nomor rekening sensitif; tampil masking (B1 R-09).

---

## 3. Domain Catalog

### 3.1 `categories` — new — final
- **Purpose:** taksonomi katalog (filter & kategori buku).
- **Constraints:** `UNIQUE(slug)`, `UNIQUE(name)`.

### 3.2 `books` — new — final
- **Purpose:** sumber tunggal data buku untuk katalog, keranjang, order, library, ulasan.
- **PK/FK:** `publisher_profile_id` → `publisher_profiles` RESTRICT.
- **Kolom inti:** `title`, `slug` UNIQUE, `author_name`, `description`, `price` (integer IDR), `discount_percent`, `isbn`, `page_count`, `cover_path`, `preview_path`, `file_path` (private), `status`, `published_at`.
- **Status:** draft|published|taken_down|archived (D-23).
- **Lifecycle:** harga berubah tidak memengaruhi order historis (snapshot di `order_items`); `taken_down` menarik dari katalog tetapi entitlement lama tetap (BR-32/BR-24).

### 3.3 `book_categories` — new — final
- **Purpose:** relasi many-to-many buku–kategori.
- **PK:** `id`; `UNIQUE(book_id, category_id)`; `is_primary` untuk kategori utama.
- **Alasan:** UI mendukung filter multi-kategori; ERD lama hanya `genre` (C-17, D-05).

---

## 4. Domain Cart

### 4.1 `carts` — new — final
- **Purpose:** keranjang aktif per user (satu cart per user).
- **Constraints:** `UNIQUE(user_id)`.
- **Aturan:** guest cart tidak didukung (UC-09 pra-syarat login; D-21).

### 4.2 `cart_items` — new — final
- **Purpose:** item keranjang mutable.
- **Constraints:** `UNIQUE(cart_id, book_id)`; `quantity` default 1 (e-book = 1 lisensi; D-22).
- **Lifecycle:** dihapus saat checkout sukses; **bukan** sumber histori (histori = `order_items`).

---

## 5. Domain Order

### 5.1 `orders` — new — final
- **Purpose:** header transaksi pembelian.
- **Constraints:** `UNIQUE(reference)`; FK `buyer_user_id` → `users` RESTRICT.
- **Kolom inti:** `reference` (`IKP-YYYYMMDD-NNN`), `status`, `subtotal`, `discount_total`, `service_fee`, `total`, `currency`, `payment_expires_at`, `paid_at`, `cancelled_at`.
- **Status:** awaiting_payment|paid|cancelled|expired (doc 07).
- **Invariant:** `total = subtotal − discount_total + service_fee` (application-level).

### 5.2 `order_items` — new — final
- **Purpose:** baris pesanan immutable + atribusi penerbit.
- **Constraints:** `UNIQUE(order_id, book_id)`; FK `order_id` RESTRICT, `book_id` RESTRICT, `publisher_profile_id` RESTRICT.
- **Snapshot:** `book_title`, `book_slug`, `unit_price`, `quantity`, `discount_amount`, `subtotal`, `platform_fee_amount`, `publisher_earning_amount`.
- **Multi-publisher:** didukung per item (setiap item punya `publisher_profile_id`); tidak mengubah satu pesanan menjadi beberapa transaksi (D-07 → satu order, banyak penerbit).

---

## 6. Domain Payment

### 6.1 `payments` — new — final
- **Purpose:** satu percobaan pembayaran untuk satu order (retry = baris baru).
- **Constraints:** `UNIQUE(merchant_reference)`; FK `order_id` → `orders` RESTRICT; index `(order_id, status)`, `(gateway_transaction_id)`.
- **Kolom inti:** `provider`, `merchant_reference`, `gateway_transaction_id`, `method`, `amount`, `currency`, `status`, `gateway_status`, `expires_at`, `paid_at`, `last_verified_at`.
- **Status:** pending|paid|failed|expired|cancelled (doc 07/08).

### 6.2 `payment_notifications` — new — final
- **Purpose:** catatan callback gateway, dedupe, audit.
- **Constraints:** `UNIQUE(payload_hash)`; FK `payment_id` NULL → `payments` RESTRICT; index `(merchant_reference)`.
- **Kolom:** `provider`, `merchant_reference`, `gateway_status`, `gross_amount`, `payload_hash` (sha256 payload ternormalisasi), `signature_verified`, `processing_result`, `processed_at`.
- **Catatan:** pemetaan nama field Midtrans diverifikasi pada B3/implementasi (D-09).

---

## 7. Domain Library & Reading

### 7.1 `book_entitlements` — new — final
- **Purpose:** hak baca user atas buku (satu sumber ownership).
- **Constraints:** `UNIQUE(user_id, book_id)`; FK `user_id` RESTRICT, `book_id` RESTRICT, `order_item_id` NULL RESTRICT.
- **Status:** active|revoked; `granted_at`, `revoked_at`.
- **Aturan:** hanya dibuat dari pembayaran terverifikasi (BR-17); tidak dibuat saat order pending.

### 7.2 `reading_progress` — new — final
- **Purpose:** posisi baca terakhir + persentase.
- **Constraints:** `UNIQUE(user_id, book_id)`.
- **Kolom:** `position` (string format bebas — B5 menetapkan format per tipe buku), `progress_percent` (0–100), `last_read_at`, `completed_at`.
- **Alasan string position:** format e-book belum final (B2 §15).

### 7.3 `bookmarks` — new — final
- **Purpose:** penanda halaman.
- **Constraints:** `UNIQUE(user_id, book_id, position)`.
- **Kolom:** `position`, `label`, `created_at`.

---

## 8. Domain Reviews & Moderation

### 8.1 `reviews` — new — final (bentuk rating = **requires approval**)
- **Purpose:** ulasan pembeli atas buku.
- **Constraints:** `UNIQUE(user_id, book_id)`; FK `user_id` RESTRICT, `book_id` RESTRICT, `order_item_id` NULL RESTRICT.
- **Kolom:** `rating` (1–5), `comment`, `status`, `published_at`.
- **Catatan:** UC-20 meminta 4 dimensi; UI hanya 1 bintang → D-11 provisional. Kolom tambahan dapat ditambahkan additive tanpa merusak tabel.

### 8.2 `review_replies` — new — final
- **Purpose:** balasan resmi penerbit.
- **Constraints:** `UNIQUE(review_id)`; FK `review_id` CASCADE, `publisher_profile_id` RESTRICT.
- **Aturan:** hanya pemilik buku (policy B7).

### 8.3 `content_reports` — new — final
- **Purpose:** laporan konten (buku/ulasan/topik/balasan) — satu lifecycle.
- **Kolom:** `target_type`, `target_id`, `reason`, `details`, `status`, `handled_by_user_id`, `handled_at`.
- **Catatan:** polymorphic → **tanpa FK** ke target (didokumentasikan; validasi di aplikasi).
- **Status:** pending|actioned|dismissed.

### 8.4 `admin_audit_logs` — new — final
- **Purpose:** jejak aksi administratif lintas domain.
- **Kolom:** `actor_user_id`, `action`, `target_type`, `target_id`, `meta` JSON NULL, `created_at`.

---

## 9. Domain Publisher Finance

### 9.1 `publisher_earnings` — new — final
- **Purpose:** pendapatan per item terjual.
- **Constraints:** `UNIQUE(order_item_id)`; FK `publisher_profile_id` RESTRICT, `withdrawal_id` NULL RESTRICT.
- **Kolom:** `gross_amount`, `platform_fee_amount`, `net_amount`, `status`, `available_at`.
- **Status:** pending|available|reserved|withdrawn|reversed.
- **Aturan:** hanya dibuat dari order lunas; satu item = satu earning (D-09).

### 9.2 `withdrawals` — new — final
- **Purpose:** pengajuan pencairan + snapshot rekening.
- **Kolom:** `amount`, `status`, `bank_name`, `bank_account_number` (encrypted), `bank_account_holder`, `requested_at`, `reviewed_by_user_id`, `reviewed_at`, `rejection_reason`, `completed_at`, `proof_path`.
- **Status:** requested|under_review|approved|rejected|completed (doc 07).
- **Alasan snapshot:** histori pencairan tetap akurat bila rekening berubah (D-10).

### 9.3 `withdrawal_status_histories` — new — final
- **Purpose:** audit transisi status pencairan.
- **FK:** `withdrawal_id` CASCADE, `actor_user_id` NULL RESTRICT.

---

## 10. Domain Literacy Content

### 10.1 `events` — new — final
- **Purpose:** agenda literasi (judul, jadwal, lokasi, biaya, rundown).
- **Constraints:** `UNIQUE(slug)`; `status` draft|published|archived.

### 10.2 `news_articles` — new — final
- **Purpose:** artikel berita literasi.
- **Constraints:** `UNIQUE(slug)`; `status` draft|published|archived.
- **Alasan tabel terpisah:** atribut & lifecycle berbeda (B2 §19).

---

## 11. Domain Community (**provisional**)

### 11.1 `communities`
- **Constraints:** `UNIQUE(slug)`; `status` active|inactive.
- **Provisional:** ownership unresolved (B1 G-01).

### 11.2 `community_members`
- **Constraints:** `UNIQUE(community_id, user_id)`; status active|left|removed.

### 11.3 `community_topics`
- **FK:** `community_id` CASCADE, `author_user_id` RESTRICT; `status` published|removed.

### 11.4 `community_replies`
- **FK:** `topic_id` CASCADE, `author_user_id` RESTRICT, `parent_reply_id` NULL self-RESTRICT.
- **Invariant:** parent harus berada pada topic yang sama — **application-level** (tidak dapat dijaga FK sederhana; D-24).

---

## 12. Tabel framework yang dipertahankan

| Tabel | Status | Catatan |
|---|---|---|
| `users` | retain + 2 kolom | lihat §1.1 |
| `password_reset_tokens` | retain | dipakai B6 |
| `sessions` | retain | driver runtime saat ini `file`; tabel siap bila `database` |
| `cache`, `cache_locks` | retain | idle |
| `jobs`, `job_batches`, `failed_jobs` | retain | dibutuhkan untuk expiry/reminder B3 |

---

## 13. Prinsip konsistensi lintas domain

1. **Uang** integer IDR; tidak ada float. Fee/earning `NULL` hingga kebijakan ditetapkan (D-12).
2. **Waktu** UTC; kolom `*_at` bermakna kejadian bisnis.
3. **Status** string + enum aplikasi (B5), dengan transisi di doc 07.
4. **Immutable:** `order_items` tidak di-update setelah order `paid`; `withdrawals` snapshot rekening.
5. **Delete:** RESTRICT default untuk data master/histori; CASCADE hanya untuk anak yang tidak bermakna tanpa induk (`cart_items`, `community_topics` ⊂ `communities`, `withdrawal_status_histories`, `review_replies`). Detail per FK di doc 05.
6. **Tidak ada** tabel statistik, invoice, atau riwayat yang menduplikasi transaksi.