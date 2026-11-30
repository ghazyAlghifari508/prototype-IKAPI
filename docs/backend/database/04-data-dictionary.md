# B2 / 04 — Data Dictionary

Design-only. Tipe MySQL 8.4. Semua tabel `InnoDB`, `utf8mb4`.
Uang = `INT UNSIGNED` (rupiah). Waktu bisnis = `DATETIME`; timestamp baris = `TIMESTAMP NULL` (Laravel).

Legenda: `PK` primary key, `UQ` unique, `FK` foreign key, `IX` index.

---

## 1. Framework tables (retained)

### `users` — identity
Purpose: kredensial & peran. UC-01/02/28/29/39. Owner: Auth (Fadli). Consumers: semua.

| Column | MySQL type | Nullable | Default | Key/constraint | Description | Sensitive |
|---|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK | Identitas internal | no |
| name | VARCHAR(255) | no | — | — | Nama tampilan akun | no |
| email | VARCHAR(255) | no | — | UQ | Login & notifikasi; harus unik (UC-01) | yes |
| email_verified_at | TIMESTAMP | yes | NULL | — | Waktu verifikasi email | no |
| password | VARCHAR(255) | no | — | — | Hash bcrypt; tidak pernah plaintext | yes |
| role | VARCHAR(20) | no | `buyer` | IX | buyer\|publisher\|admin (D-01) | no |
| status | VARCHAR(20) | no | `active` | IX | active\|inactive\|suspended (UC-40) | no |
| remember_token | VARCHAR(100) | yes | NULL | — | Token "remember me" | yes |
| created_at | TIMESTAMP | yes | NULL | — | — | no |
| updated_at | TIMESTAMP | yes | NULL | — | — | no |

### `password_reset_tokens` (retained)
| Column | Type | Null | Default | Key | Description | Sensitive |
|---|---|---|---|---|---|---|
| email | VARCHAR(255) | no | — | PK | Email pemilik token | yes |
| token | VARCHAR(255) | no | — | — | Token reset (hashed oleh broker) | yes |
| created_at | TIMESTAMP | yes | NULL | — | Waktu terbit | no |

### `sessions` (retained)
| Column | Type | Null | Default | Key | Description | Sensitive |
|---|---|---|---|---|---|---|
| id | VARCHAR(255) | no | — | PK | Session id | yes |
| user_id | BIGINT UNSIGNED | yes | NULL | IX | Pemilik sesi (tanpa FK, mengikuti skeleton) | no |
| ip_address | VARCHAR(45) | yes | NULL | — | IP klien | yes |
| user_agent | TEXT | yes | NULL | — | User agent | no |
| payload | LONGTEXT | no | — | — | Data sesi terenkode | yes |
| last_activity | INT | no | — | IX | Unix timestamp aktivitas | no |

### `cache` / `cache_locks` / `jobs` / `job_batches` / `failed_jobs` (retained, unchanged)
Definisi mengikuti migration existing `0001_01_01_000001_create_cache_table.php` dan `0001_01_01_000002_create_jobs_table.php`. Tidak ada kolom baru. Fungsi: cache, lock, queue, batch, failed job. Akan dipakai bila `CACHE_STORE`/`QUEUE_CONNECTION` diganti ke `database` (B3/B6).

---

## 2. Identity & preferences

### `buyer_profiles`
Purpose: profil pembeli (UC-03). FK `user_id` UQ → `users` RESTRICT. Soft delete: tidak.

| Column | Type | Null | Default | Key | Description | Sensitive |
|---|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK | — | no |
| user_id | BIGINT UNSIGNED | no | — | UQ, FK | Pemilik profil (1:1) | no |
| phone | VARCHAR(20) | yes | NULL | — | Nomor HP pembeli | yes |
| avatar_path | VARCHAR(255) | yes | NULL | — | Path avatar di storage publik | no |
| address | TEXT | yes | NULL | — | Alamat pengiriman/kontak; **pending** D-20 | yes |
| created_at | TIMESTAMP | yes | NULL | — | — | no |
| updated_at | TIMESTAMP | yes | NULL | — | — | no |

### `reading_preferences` — provisional (G-09)
Purpose: hasil onboarding (menggantikan `ikapi_reading_prefs_demo`).

| Column | Type | Null | Default | Key | Description | Sensitive |
|---|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK | — | no |
| user_id | BIGINT UNSIGNED | no | — | UQ, FK | Pembeli | no |
| reading_style | VARCHAR(30) | yes | NULL | — | Gaya baca pilihan (mis. santai) | no |
| daily_duration | VARCHAR(20) | yes | NULL | — | Target durasi harian | no |
| completed_at | DATETIME | yes | NULL | — | Kapan wizard selesai | no |
| created_at | TIMESTAMP | yes | NULL | — | — | no |
| updated_at | TIMESTAMP | yes | NULL | — | — | no |

### `reading_preference_categories`
Purpose: kategori minat yang dipilih (many-to-many).

| Column | Type | Null | Default | Key | Description | Sensitive |
|---|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK | — | no |
| reading_preference_id | BIGINT UNSIGNED | no | — | FK CASCADE | Preferensi induk | no |
| category_id | BIGINT UNSIGNED | no | — | FK RESTRICT | Kategori minat | no |
| created_at | TIMESTAMP | yes | NULL | — | — | no |
| — | — | — | — | UQ(reading_preference_id, category_id) | Cegah duplikat | — |

---

## 3. Publisher

### `publisher_profiles`
Purpose: identitas penerbit + status approval (UC-28/30/40).

| Column | Type | Null | Default | Key | Description | Sensitive |
|---|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK | — | no |
| user_id | BIGINT UNSIGNED | no | — | UQ, FK | Akun penerbit (1:1) | no |
| publisher_name | VARCHAR(255) | no | — | — | Nama badan penerbit | no |
| slug | VARCHAR(255) | no | — | UQ | Slug publik | no |
| pic_name | VARCHAR(255) | yes | NULL | — | Nama penanggung jawab | yes |
| phone | VARCHAR(20) | yes | NULL | — | Telepon penerbit | yes |
| address | TEXT | yes | NULL | — | Alamat penerbit | yes |
| ikapi_member_number | VARCHAR(50) | yes | NULL | IX | Nomor anggota IKAPI (dipakai verifikasi) | no |
| logo_path | VARCHAR(255) | yes | NULL | — | Logo publik | no |
| status | VARCHAR(20) | no | `pending` | IX | pending\|approved\|rejected (D-03) | no |
| approved_at | DATETIME | yes | NULL | — | Waktu disetujui | no |
| created_at | TIMESTAMP | yes | NULL | — | — | no |
| updated_at | TIMESTAMP | yes | NULL | — | — | no |

### `publisher_verifications`
Purpose: histori keputusan verifikasi (UC-40, D-03).

| Column | Type | Null | Default | Key | Description | Sensitive |
|---|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK | — | no |
| publisher_profile_id | BIGINT UNSIGNED | no | — | FK CASCADE | Penerbit yang direview | no |
| decision | VARCHAR(20) | no | — | — | approved\|rejected | no |
| reason | TEXT | yes | NULL | — | Alasan penolakan (UC-40) | no |
| reviewed_by_user_id | BIGINT UNSIGNED | no | — | FK RESTRICT | Admin pelaku | no |
| reviewed_at | DATETIME | no | — | — | Waktu keputusan | no |
| created_at | TIMESTAMP | yes | NULL | — | — | no |

### `publisher_bank_accounts`
Purpose: rekening pencairan (UC-30/36/44). Nomor rekening terenkripsi di aplikasi (D-10).

| Column | Type | Null | Default | Key | Description | Sensitive |
|---|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK | — | no |
| publisher_profile_id | BIGINT UNSIGNED | no | — | FK RESTRICT | Pemilik rekening | no |
| bank_name | VARCHAR(100) | no | — | — | Nama bank | no |
| account_number | VARCHAR(255) | no | — | — | Nomor rekening (ciphertext) | **yes** |
| account_holder | VARCHAR(255) | no | — | — | Nama pemilik rekening | **yes** |
| is_primary | BOOLEAN | no | 0 | IX | Rekening utama | no |
| verified_at | DATETIME | yes | NULL | — | Waktu verifikasi admin | no |
| created_at | TIMESTAMP | yes | NULL | — | — | no |
| updated_at | TIMESTAMP | yes | NULL | — | — | no |

---

## 4. Catalog

### `categories`
| Column | Type | Null | Default | Key | Description | Sensitive |
|---|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK | — | no |
| name | VARCHAR(100) | no | — | UQ | Nama kategori | no |
| slug | VARCHAR(100) | no | — | UQ | Slug filter | no |
| created_at | TIMESTAMP | yes | NULL | — | — | no |
| updated_at | TIMESTAMP | yes | NULL | — | — | no |

### `books`
Purpose: sumber tunggal buku (UC-04/05/06/08/32/33/41). File e-book privat.

| Column | Type | Null | Default | Key | Description | Sensitive |
|---|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK | — | no |
| publisher_profile_id | BIGINT UNSIGNED | no | — | FK RESTRICT | Penerbit pemilik buku | no |
| title | VARCHAR(255) | no | — | IX/FULLTEXT | Judul buku | no |
| slug | VARCHAR(255) | no | — | UQ | URL detail/preview | no |
| author_name | VARCHAR(255) | no | — | IX/FULLTEXT | Nama penulis (teks; bukan akun) | no |
| description | TEXT | yes | NULL | — | Sinopsis | no |
| price | INT UNSIGNED | no | — | — | Harga rupiah saat ini | no |
| discount_percent | TINYINT UNSIGNED | no | 0 | — | Diskon publik 0–100 (UC-32) | no |
| isbn | VARCHAR(20) | yes | NULL | — | ISBN bila tersedia | no |
| page_count | SMALLINT UNSIGNED | yes | NULL | — | Jumlah halaman (reader) | no |
| cover_path | VARCHAR(255) | yes | NULL | — | Sampul publik | no |
| preview_path | VARCHAR(255) | yes | NULL | — | Sampel publik/terbatas | no |
| file_path | VARCHAR(255) | yes | NULL | — | File e-book penuh — **wajib disk privat** | **yes** |
| status | VARCHAR(20) | no | `draft` | IX | draft\|published\|taken_down\|archived | no |
| published_at | DATETIME | yes | NULL | IX | Waktu terbit | no |
| created_at | TIMESTAMP | yes | NULL | — | — | no |
| updated_at | TIMESTAMP | yes | NULL | — | — | no |

### `book_categories`
| Column | Type | Null | Default | Key | Description | Sensitive |
|---|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK | — | no |
| book_id | BIGINT UNSIGNED | no | — | FK CASCADE | Buku | no |
| category_id | BIGINT UNSIGNED | no | — | FK RESTRICT, IX | Kategori | no |
| is_primary | BOOLEAN | no | 0 | — | Kategori utama untuk tampilan | no |
| created_at | TIMESTAMP | yes | NULL | — | — | no |
| — | — | — | — | UQ(book_id, category_id) | Cegah duplikat | — |

---

## 5. Cart

### `carts`
| Column | Type | Null | Default | Key | Description | Sensitive |
|---|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK | — | no |
| user_id | BIGINT UNSIGNED | no | — | UQ, FK CASCADE | Pembeli (1 cart aktif) | no |
| created_at | TIMESTAMP | yes | NULL | — | — | no |
| updated_at | TIMESTAMP | yes | NULL | — | — | no |

### `cart_items`
| Column | Type | Null | Default | Key | Description | Sensitive |
|---|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK | — | no |
| cart_id | BIGINT UNSIGNED | no | — | FK CASCADE | Keranjang induk | no |
| book_id | BIGINT UNSIGNED | no | — | FK RESTRICT, IX | Buku yang ditambahkan | no |
| quantity | SMALLINT UNSIGNED | no | 1 | — | Kuantitas; e-book = 1 (D-22) | no |
| added_at | DATETIME | no | — | — | Waktu ditambahkan | no |
| created_at | TIMESTAMP | yes | NULL | — | — | no |
| updated_at | TIMESTAMP | yes | NULL | — | — | no |
| — | — | — | — | UQ(cart_id, book_id) | Satu baris per buku | — |

---

## 6. Orders

### `orders`
Purpose: header pesanan (UC-11/14/16/17/43).

| Column | Type | Null | Default | Key | Description | Sensitive |
|---|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK | — | no |
| reference | VARCHAR(30) | no | — | UQ | Nomor pesanan eksternal (`IKP-YYYYMMDD-NNN`) | no |
| buyer_user_id | BIGINT UNSIGNED | no | — | FK RESTRICT, IX | Pembeli | no |
| status | VARCHAR(20) | no | `awaiting_payment` | IX | awaiting_payment\|paid\|cancelled\|expired | no |
| subtotal | INT UNSIGNED | no | — | — | Jumlah harga item sebelum diskon/fee | no |
| discount_total | INT UNSIGNED | no | 0 | — | Total diskon item | no |
| service_fee | INT UNSIGNED | no | 0 | — | Biaya layanan (kebijakan D-12) | no |
| total | INT UNSIGNED | no | — | — | Total tagihan = subtotal − diskon + fee | no |
| currency | CHAR(3) | no | `IDR` | — | Mata uang | no |
| payment_expires_at | DATETIME | yes | NULL | IX | Batas waktu bayar (UC-14) | no |
| paid_at | DATETIME | yes | NULL | — | Waktu lunas terverifikasi | no |
| cancelled_at | DATETIME | yes | NULL | — | Waktu batal/kedaluwarsa | no |
| created_at | TIMESTAMP | yes | NULL | — | — | no |
| updated_at | TIMESTAMP | yes | NULL | — | — | no |

### `order_items`
Purpose: baris pesanan immutable + snapshot + atribusi penerbit (UC-11/31/34/35).

| Column | Type | Null | Default | Key | Description | Sensitive |
|---|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK | — | no |
| order_id | BIGINT UNSIGNED | no | — | FK RESTRICT | Pesanan induk | no |
| book_id | BIGINT UNSIGNED | no | — | FK RESTRICT, IX | Buku yang dibeli | no |
| publisher_profile_id | BIGINT UNSIGNED | no | — | FK RESTRICT, IX | Penerbit penerima pendapatan | no |
| book_title | VARCHAR(255) | no | — | — | Snapshot judul saat beli | no |
| book_slug | VARCHAR(255) | no | — | — | Snapshot slug | no |
| unit_price | INT UNSIGNED | no | — | — | Harga satuan saat beli | no |
| quantity | SMALLINT UNSIGNED | no | 1 | — | Jumlah lisensi | no |
| discount_amount | INT UNSIGNED | no | 0 | — | Diskon per baris | no |
| subtotal | INT UNSIGNED | no | — | — | unit_price×qty − diskon | no |
| platform_fee_amount | INT UNSIGNED | yes | NULL | — | Porsi platform (NULL sampai kebijakan, D-12) | no |
| publisher_earning_amount | INT UNSIGNED | yes | NULL | — | Porsi penerbit (NULL sampai kebijakan) | no |
| created_at | TIMESTAMP | yes | NULL | — | — | no |
| updated_at | TIMESTAMP | yes | NULL | — | — | no |
| — | — | — | — | UQ(order_id, book_id) | Satu baris per buku per order | — |

---

## 7. Payments

### `payments`
Purpose: satu percobaan pembayaran (retry = baris baru); status terpisah dari order (D-06).

| Column | Type | Null | Default | Key | Description | Sensitive |
|---|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK | — | no |
| order_id | BIGINT UNSIGNED | no | — | FK RESTRICT, IX | Order yang dibayar | no |
| provider | VARCHAR(30) | no | `midtrans` | IX | Penyedia gateway | no |
| merchant_reference | VARCHAR(64) | no | — | UQ | Referensi transaksi internal ke gateway (dibuat server) | no |
| gateway_transaction_id | VARCHAR(100) | yes | NULL | IX | ID transaksi dari gateway | no |
| method | VARCHAR(30) | no | — | — | qris\|va_bca\|va_mandiri\|va_bni\|va_bri\|shopeepay\|credit_card | no |
| amount | INT UNSIGNED | no | — | — | Nominal yang ditagih (verifikasi server) | no |
| currency | CHAR(3) | no | `IDR` | — | — | no |
| status | VARCHAR(20) | no | `pending` | IX | pending\|paid\|failed\|expired\|cancelled | no |
| gateway_status | VARCHAR(30) | yes | NULL | — | Status mentah gateway (normalisasi di aplikasi) | no |
| expires_at | DATETIME | yes | NULL | IX | Batas waktu percobaan | no |
| paid_at | DATETIME | yes | NULL | — | Waktu paid terverifikasi | no |
| last_verified_at | DATETIME | yes | NULL | — | Verifikasi status terakhir | no |
| created_at | TIMESTAMP | yes | NULL | — | — | no |
| updated_at | TIMESTAMP | yes | NULL | — | — | no |
| — | — | — | — | IX(order_id, status) | Lookup status per order | — |

### `payment_notifications`
Purpose: callback gateway + idempotency (UC-13). Field gateway = provisional (D-09).

| Column | Type | Null | Default | Key | Description | Sensitive |
|---|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK | — | no |
| payment_id | BIGINT UNSIGNED | yes | NULL | FK RESTRICT | Payment yang cocok (NULL bila belum dapat dipetakan) | no |
| provider | VARCHAR(30) | no | — | — | Gateway pengirim | no |
| merchant_reference | VARCHAR(64) | no | — | IX | Referensi dari payload | no |
| gateway_status | VARCHAR(30) | no | — | — | Status mentah (settlement/pending/expire/deny/cancel) | no |
| gross_amount | INT UNSIGNED | no | — | — | Nominal dari payload (dibandingkan server) | no |
| payload_hash | CHAR(64) | no | — | UQ | SHA-256 payload ternormalisasi → dedupe | no |
| signature_verified | BOOLEAN | no | 0 | — | Hasil verifikasi signature gateway | no |
| processing_result | VARCHAR(20) | yes | NULL | IX | accepted\|ignored\|rejected | no |
| processed_at | DATETIME | yes | NULL | — | Kapan diproses | no |
| created_at | TIMESTAMP | yes | NULL | — | Kapan diterima | no |

---

## 8. Library & Reading

### `book_entitlements`
Purpose: hak baca (UC-18/23/24).

| Column | Type | Null | Default | Key | Description | Sensitive |
|---|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK | — | no |
| user_id | BIGINT UNSIGNED | no | — | FK RESTRICT, IX | Pembaca | no |
| book_id | BIGINT UNSIGNED | no | — | FK RESTRICT, IX | Buku | no |
| order_item_id | BIGINT UNSIGNED | yes | NULL | FK RESTRICT, IX | Sumber pembelian | no |
| status | VARCHAR(20) | no | `active` | IX | active\|revoked | no |
| granted_at | DATETIME | no | — | — | Waktu hak diberikan | no |
| revoked_at | DATETIME | yes | NULL | — | Waktu hak dicabut (bila ada) | no |
| created_at | TIMESTAMP | yes | NULL | — | — | no |
| updated_at | TIMESTAMP | yes | NULL | — | — | no |
| — | — | — | — | UQ(user_id, book_id) | Satu entitlement aktif per buku | — |

### `reading_progress`
| Column | Type | Null | Default | Key | Description | Sensitive |
|---|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK | — | no |
| user_id | BIGINT UNSIGNED | no | — | FK RESTRICT | Pembaca | no |
| book_id | BIGINT UNSIGNED | no | — | FK RESTRICT | Buku | no |
| position | VARCHAR(100) | yes | NULL | — | Penanda posisi (format ditetapkan B5) | no |
| progress_percent | TINYINT UNSIGNED | no | 0 | — | 0–100 | no |
| last_read_at | DATETIME | yes | NULL | — | Aktivitas baca terakhir | no |
| completed_at | DATETIME | yes | NULL | — | Waktu selesai | no |
| created_at | TIMESTAMP | yes | NULL | — | — | no |
| updated_at | TIMESTAMP | yes | NULL | — | — | no |
| — | — | — | — | UQ(user_id, book_id) | Satu progres per buku | — |

### `bookmarks`
| Column | Type | Null | Default | Key | Description | Sensitive |
|---|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK | — | no |
| user_id | BIGINT UNSIGNED | no | — | FK RESTRICT, IX | Pemilik | no |
| book_id | BIGINT UNSIGNED | no | — | FK RESTRICT, IX | Buku | no |
| position | VARCHAR(100) | no | — | — | Halaman/penanda | no |
| label | VARCHAR(100) | yes | NULL | — | Catatan singkat | no |
| created_at | TIMESTAMP | yes | NULL | — | — | no |
| — | — | — | — | UQ(user_id, book_id, position) | Cegah duplikat (UC-19) | — |

---

## 9. Reviews & Moderation

### `reviews`
| Column | Type | Null | Default | Key | Description | Sensitive |
|---|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK | — | no |
| user_id | BIGINT UNSIGNED | no | — | FK RESTRICT | Penulis ulasan | no |
| book_id | BIGINT UNSIGNED | no | — | FK RESTRICT, IX | Buku yang diulas | no |
| order_item_id | BIGINT UNSIGNED | yes | NULL | FK RESTRICT | Bukti pembelian (UC-20) | no |
| rating | TINYINT UNSIGNED | no | — | — | 1–5 (bentuk 4 dimensi = D-11) | no |
| comment | TEXT | yes | NULL | — | Teks ulasan (disanitasi saat render) | no |
| status | VARCHAR(20) | no | `published` | IX | published\|hidden\|removed (UC-42) | no |
| published_at | DATETIME | yes | NULL | IX | Waktu tampil | no |
| created_at | TIMESTAMP | yes | NULL | — | — | no |
| updated_at | TIMESTAMP | yes | NULL | — | — | no |
| — | — | — | — | UQ(user_id, book_id) | Satu ulasan per buku | — |

### `review_replies`
| Column | Type | Null | Default | Key | Description | Sensitive |
|---|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK | — | no |
| review_id | BIGINT UNSIGNED | no | — | UQ, FK CASCADE | Ulasan yang dibalas | no |
| publisher_profile_id | BIGINT UNSIGNED | no | — | FK RESTRICT, IX | Penerbit pemilik buku | no |
| body | TEXT | no | — | — | Isi balasan resmi (UC-38) | no |
| created_at | TIMESTAMP | yes | NULL | — | — | no |
| updated_at | TIMESTAMP | yes | NULL | — | — | no |

### `content_reports`
| Column | Type | Null | Default | Key | Description | Sensitive |
|---|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK | — | no |
| reporter_user_id | BIGINT UNSIGNED | no | — | FK RESTRICT | Pelapor | no |
| target_type | VARCHAR(20) | no | — | IX | review\|book\|topic\|reply | no |
| target_id | BIGINT UNSIGNED | no | — | IX | ID entitas target (polymorphic, tanpa FK) | no |
| reason | VARCHAR(50) | no | — | — | Kategori alasan | no |
| details | TEXT | yes | NULL | — | Penjelasan pelapor | no |
| status | VARCHAR(20) | no | `pending` | IX | pending\|actioned\|dismissed | no |
| handled_by_user_id | BIGINT UNSIGNED | yes | NULL | FK RESTRICT | Admin penindak | no |
| handled_at | DATETIME | yes | NULL | — | Waktu tindakan | no |
| created_at | TIMESTAMP | yes | NULL | — | — | no |
| updated_at | TIMESTAMP | yes | NULL | — | — | no |

### `admin_audit_logs`
| Column | Type | Null | Default | Key | Description | Sensitive |
|---|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK | — | no |
| actor_user_id | BIGINT UNSIGNED | no | — | FK RESTRICT, IX | Admin pelaku | no |
| action | VARCHAR(50) | no | — | — | Aksi (mis. publisher.approved, book.taken_down, withdrawal.completed) | no |
| target_type | VARCHAR(30) | yes | NULL | IX | Jenis target | no |
| target_id | BIGINT UNSIGNED | yes | NULL | IX | ID target | no |
| meta | JSON | yes | NULL | — | Detail tambahan (tanpa data sensitif) | no |
| created_at | TIMESTAMP | yes | NULL | — | — | no |

---

## 10. Publisher Finance

### `publisher_earnings`
| Column | Type | Null | Default | Key | Description | Sensitive |
|---|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK | — | no |
| publisher_profile_id | BIGINT UNSIGNED | no | — | FK RESTRICT, IX | Penerima | no |
| order_item_id | BIGINT UNSIGNED | no | — | UQ, FK RESTRICT | Sumber tunggal pendapatan | no |
| gross_amount | INT UNSIGNED | no | — | — | Nilai kotor item | no |
| platform_fee_amount | INT UNSIGNED | no | 0 | — | Porsi platform (0 = belum berlaku) | no |
| net_amount | INT UNSIGNED | no | — | — | gross − fee | no |
| status | VARCHAR(20) | no | `pending` | IX | pending\|available\|reserved\|withdrawn\|reversed | no |
| available_at | DATETIME | yes | NULL | — | Kapan menjadi available | no |
| withdrawal_id | BIGINT UNSIGNED | yes | NULL | FK RESTRICT, IX | Pencairan yang memakai dana ini | no |
| created_at | TIMESTAMP | yes | NULL | — | — | no |
| updated_at | TIMESTAMP | yes | NULL | — | — | no |

### `withdrawals`
| Column | Type | Null | Default | Key | Description | Sensitive |
|---|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK | — | no |
| publisher_profile_id | BIGINT UNSIGNED | no | — | FK RESTRICT, IX | Pengaju | no |
| amount | INT UNSIGNED | no | — | — | Nominal diminta (≥ minimum, D-13) | no |
| status | VARCHAR(20) | no | `requested` | IX | requested\|under_review\|approved\|rejected\|completed | no |
| bank_name | VARCHAR(100) | no | — | — | Snapshot bank | no |
| bank_account_number | VARCHAR(255) | no | — | — | Snapshot nomor (ciphertext) | **yes** |
| bank_account_holder | VARCHAR(255) | no | — | — | Snapshot pemilik | **yes** |
| requested_at | DATETIME | no | — | IX | Waktu pengajuan | no |
| reviewed_by_user_id | BIGINT UNSIGNED | yes | NULL | FK RESTRICT | Admin peninjau | no |
| reviewed_at | DATETIME | yes | NULL | — | Waktu tinjauan | no |
| rejection_reason | TEXT | yes | NULL | — | Alasan penolakan (UC-44) | no |
| completed_at | DATETIME | yes | NULL | — | Waktu selesai | no |
| proof_path | VARCHAR(255) | yes | NULL | — | Bukti transfer (UC-45; pengunggah = open, D-14) | **yes** |
| created_at | TIMESTAMP | yes | NULL | — | — | no |
| updated_at | TIMESTAMP | yes | NULL | — | — | no |

### `withdrawal_status_histories`
| Column | Type | Null | Default | Key | Description | Sensitive |
|---|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK | — | no |
| withdrawal_id | BIGINT UNSIGNED | no | — | FK CASCADE, IX | Pencairan | no |
| from_status | VARCHAR(20) | yes | NULL | — | Status sebelum | no |
| to_status | VARCHAR(20) | no | — | — | Status sesudah | no |
| actor_user_id | BIGINT UNSIGNED | yes | NULL | FK RESTRICT | Pelaku (NULL = sistem) | no |
| reason | TEXT | yes | NULL | — | Alasan perubahan | no |
| created_at | TIMESTAMP | yes | NULL | — | — | no |

---

## 11. Literacy Content

### `events`
| Column | Type | Null | Default | Key | Description | Sensitive |
|---|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK | — | no |
| title | VARCHAR(255) | no | — | — | Nama event | no |
| slug | VARCHAR(255) | no | — | UQ | URL detail | no |
| description | TEXT | yes | NULL | — | Ringkasan | no |
| body | LONGTEXT | yes | NULL | — | Rundown/deskripsi lengkap | no |
| cover_path | VARCHAR(255) | yes | NULL | — | Gambar event | no |
| starts_at | DATETIME | no | — | IX | Mulai | no |
| ends_at | DATETIME | yes | NULL | — | Selesai | no |
| location | VARCHAR(255) | yes | NULL | — | Lokasi | no |
| fee | INT UNSIGNED | no | 0 | — | Biaya pendaftaran (0 = gratis) | no |
| status | VARCHAR(20) | no | `draft` | IX | draft\|published\|archived | no |
| created_by_user_id | BIGINT UNSIGNED | yes | NULL | FK RESTRICT | Admin pembuat | no |
| published_at | DATETIME | yes | NULL | IX | Waktu terbit | no |
| created_at | TIMESTAMP | yes | NULL | — | — | no |
| updated_at | TIMESTAMP | yes | NULL | — | — | no |

### `news_articles`
| Column | Type | Null | Default | Key | Description | Sensitive |
|---|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK | — | no |
| title | VARCHAR(255) | no | — | — | Judul artikel | no |
| slug | VARCHAR(255) | no | — | UQ | URL artikel | no |
| excerpt | VARCHAR(500) | yes | NULL | — | Ringkasan kartu | no |
| body | LONGTEXT | no | — | — | Isi artikel | no |
| cover_path | VARCHAR(255) | yes | NULL | — | Thumbnail | no |
| status | VARCHAR(20) | no | `draft` | IX | draft\|published\|archived | no |
| author_user_id | BIGINT UNSIGNED | yes | NULL | FK RESTRICT | Admin penulis | no |
| published_at | DATETIME | yes | NULL | IX | Waktu terbit | no |
| created_at | TIMESTAMP | yes | NULL | — | — | no |
| updated_at | TIMESTAMP | yes | NULL | — | — | no |

---

## 12. Community (**provisional** — G-01)

### `communities`
| Column | Type | Null | Default | Key | Description | Sensitive |
|---|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK | — | no |
| name | VARCHAR(255) | no | — | — | Nama komunitas | no |
| slug | VARCHAR(255) | no | — | UQ | URL | no |
| description | TEXT | yes | NULL | — | Deskripsi | no |
| focus | VARCHAR(50) | yes | NULL | — | Fokus (mis. filologi) | no |
| location | VARCHAR(100) | yes | NULL | — | Lokasi kegiatan | no |
| status | VARCHAR(20) | no | `active` | IX | active\|inactive | no |
| created_by_user_id | BIGINT UNSIGNED | yes | NULL | FK RESTRICT | Admin pembuat | no |
| created_at | TIMESTAMP | yes | NULL | — | — | no |
| updated_at | TIMESTAMP | yes | NULL | — | — | no |

### `community_members`
| Column | Type | Null | Default | Key | Description | Sensitive |
|---|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK | — | no |
| community_id | BIGINT UNSIGNED | no | — | FK CASCADE, IX | Komunitas | no |
| user_id | BIGINT UNSIGNED | no | — | FK CASCADE, IX | Anggota | no |
| status | VARCHAR(20) | no | `active` | — | active\|left\|removed | no |
| joined_at | DATETIME | no | — | — | Waktu bergabung | no |
| left_at | DATETIME | yes | NULL | — | Waktu keluar | no |
| created_at | TIMESTAMP | yes | NULL | — | — | no |
| updated_at | TIMESTAMP | yes | NULL | — | — | no |
| — | — | — | — | UQ(community_id, user_id) | Satu keanggotaan per komunitas | — |

### `community_topics`
| Column | Type | Null | Default | Key | Description | Sensitive |
|---|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK | — | no |
| community_id | BIGINT UNSIGNED | no | — | FK CASCADE, IX | Komunitas | no |
| author_user_id | BIGINT UNSIGNED | no | — | FK RESTRICT | Pembuat topik | no |
| title | VARCHAR(255) | no | — | — | Judul | no |
| body | LONGTEXT | no | — | — | Isi (dirender escaped) | no |
| status | VARCHAR(20) | no | `published` | IX | published\|removed (moderasi) | no |
| created_at | TIMESTAMP | yes | NULL | — | — | no |
| updated_at | TIMESTAMP | yes | NULL | — | — | no |

### `community_replies`
| Column | Type | Null | Default | Key | Description | Sensitive |
|---|---|---|---|---|---|---|
| id | BIGINT UNSIGNED | no | auto | PK | — | no |
| topic_id | BIGINT UNSIGNED | no | — | FK CASCADE, IX | Topik induk | no |
| author_user_id | BIGINT UNSIGNED | no | — | FK RESTRICT | Penulis balasan | no |
| parent_reply_id | BIGINT UNSIGNED | yes | NULL | FK RESTRICT (self), IX | Balasan induk (nested) | no |
| body | LONGTEXT | no | — | — | Isi (dirender escaped) | no |
| status | VARCHAR(20) | no | `published` | IX | published\|removed | no |
| created_at | TIMESTAMP | yes | NULL | — | — | no |
| updated_at | TIMESTAMP | yes | NULL | — | — | no |

---

## 13. Catatan sensitivitas

| Kategori | Tabel/kolom | Perlakuan |
|---|---|---|
| Kredensial | `users.password`, `remember_token`, `password_reset_tokens.token`, `sessions.payload` | Hash/enkripsi framework; tidak pernah ditampilkan |
| Rekening | `publisher_bank_accounts.account_number`, `withdrawals.bank_account_number` | Enkripsi application-layer (`APP_KEY`), masking saat render, akses terbatas admin/pemilik (B7) |
| Pribadi | `users.email`, `buyer_profiles.phone/address`, `publisher_profiles.pic_name/phone/address` | Hanya untuk pemilik & admin berwenang |
| File buku | `books.file_path` | Disk privat + URL bertoken; **bukan** `public/` |
| Bukti transfer | `withdrawals.proof_path` | Disk privat/terbatas |

Tidak ada kolom: nomor kartu, CVV, PIN, server key gateway, atau token GitHub.