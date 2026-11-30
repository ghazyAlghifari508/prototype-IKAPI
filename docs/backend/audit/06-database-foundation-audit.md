# B1 / 06 — Database Foundation Audit

Fase: **B1 (audit-only)**. Tidak ada migration dibuat/dijalankan, tidak ada schema diubah.
Yang diperiksa: `database/migrations/`, `database/factories/`, `database/seeders/`, `app/Models/`, `config/{database,session,cache,queue}.php`, `.env.example`, dan MySQL lokal.

---

## 1. Tiga hal yang harus dibedakan

| Lapisan | Kondisi aktual | Bukti |
|---|---|---|
| **Schema yang didefinisikan repository** | 3 migration bawaan Laravel: `users`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs` | `database/migrations/0001_01_01_000000_create_users_table.php`, `..._000001_create_cache_table.php`, `..._000002_create_jobs_table.php` |
| **Schema yang benar-benar diterapkan (runtime lokal)** | **Sama dengan repository**: 9 tabel, 3 baris di `migrations` (batch 1) — tidak ada tabel atau migration yatim | query `information_schema` + `SELECT migration,batch FROM ikapi_marketplace.migrations` (lihat §3) |
| **Schema yang masih dibutuhkan** | **Belum ada sama sekali** untuk domain bisnis (buku, keranjang, pesanan, pembayaran, perpustakaan, ulasan, komunitas, penerbit, pencairan, agenda). Seluruhnya masih fixture JSON + `localStorage` | `resources/data/ikapi/*.json`, `resources/js/ikapi/**` |

⚠️ Migration tersedia **tidak berarti** sudah dijalankan di environment lain. Yang terverifikasi hanya MySQL lokal mesin ini. DB deployment/anggota tim lain tidak diperiksa.

---

## 2. Migration yang ada (detail)

### `0001_01_01_000000_create_users_table`

| Tabel | Kolom | PK / index / constraint |
|---|---|---|
| `users` | `id`, `name`, `email`, `email_verified_at` (nullable), `password`, `remember_token`, `created_at`, `updated_at` | PK `id`; UNIQUE `email` |
| `password_reset_tokens` | `email`, `token`, `created_at` (nullable) | PK `email` |
| `sessions` | `id`, `user_id` (nullable), `ip_address(45)` (nullable), `user_agent` (text), `payload` (longText), `last_activity` (int) | PK `id`; INDEX `user_id`; INDEX `last_activity`; **`user_id` tidak punya FK constraint** |

### `0001_01_01_000001_create_cache_table`

| Tabel | Kolom | PK / index |
|---|---|---|
| `cache` | `key`, `value` (mediumText), `expiration` (bigint) | PK `key`; INDEX `expiration` |
| `cache_locks` | `key`, `owner`, `expiration` | PK `key`; INDEX `expiration` |

### `0001_01_01_000002_create_jobs_table`

| Tabel | Kolom | PK / index |
|---|---|---|
| `jobs` | `id`, `queue`, `payload`, `attempts` (smallint), `reserved_at` (nullable), `available_at`, `created_at` | PK `id`; INDEX `queue` |
| `job_batches` | `id`, `name`, `total_jobs`, `pending_jobs`, `failed_jobs`, `failed_job_ids`, `options` (nullable), `cancelled_at`, `created_at`, `finished_at` | PK `id` |
| `failed_jobs` | `id`, `uuid`, `connection`, `queue`, `payload`, `exception`, `failed_at` | PK `id`; UNIQUE `uuid`; INDEX (`connection`,`queue`,`failed_at`) |

**Foreign key:** repository **tidak mendefinisikan satu pun FK constraint**. Ini bukan bug untuk skeleton Laravel, tetapi harus disadari B2: seluruh relasi domain nanti akan memperkenalkan constraint baru, bukan menambah ke yang sudah ada.

---

## 3. Verifikasi runtime lokal (MySQL 8.4.3 Laragon)

MySQL dinyalakan sementara untuk audit, lalu dimatikan kembali.

```text
SHOW DATABASES                                  -> annpundung, blog_laravel, db_sipustaka,
                                                   ikapi_marketplace, ikapi_marketplace_test,
                                                   information_schema, mysql, performance_schema, sys
ikapi_marketplace.migrations                    -> 3 baris, batch 1:
   0001_01_01_000000_create_users_table, ..._000001_create_cache_table, ..._000002_create_jobs_table
information_schema.tables (ikapi_marketplace)   -> 9 tabel:
   cache, cache_locks, failed_jobs, job_batches, jobs, migrations,
   password_reset_tokens, sessions, users
information_schema.tables (ikapi_marketplace_test) -> 9 tabel yang sama
information_schema.columns (users)              -> id, name, email, email_verified_at, password,
                                                   remember_token, created_at, updated_at
tabel stack lama (publisher_registrations, permissions, roles, model_has_permissions,
   publisher_bank_accounts, publisher_registration_reviews, passkeys, tabel catalog) -> TIDAK ADA
ukuran: ikapi_marketplace ≈ 176 KB, ikapi_marketplace_test ≈ 160 KB
```

Kesimpulan: **local DB bersih dan konsisten dengan repository** — tidak ada baris `migrations` yatim, tidak ada tabel sisa stack Inertia/Filament. Tidak perlu pembersihan sebelum B4.

Catatan risiko (bukan kondisi saat ini): 13 migration lama dari stack sebelumnya (permissions, publisher_registrations, publisher_bank_accounts, catalog, passkeys, 2FA, phone/avatar profile) sudah tidak ada di repository. Jika ada database lain (mis. deployment) yang pernah dimigrate dari stack itu, di sana tabel-tabelnya masih ada tanpa file pengelola → perlu `migrate:fresh` atau pembersihan manual pada fase B4. Tidak dapat diverifikasi dari mesin ini.

---

## 4. Model, factory, dan seeder

| Item | Isi | Bukti |
|---|---|---|
| `App\Models\User` | Extends `Illuminate\Foundation\Auth\User`; `HasFactory`, `Notifiable`; `$fillable = [name, email, password]`; `$hidden = [password, remember_token]`; casts: `email_verified_at => datetime`, `password => hashed` | `app/Models/User.php:9-49` |
| Relasi model | **Tidak ada** — nol method relasi, nol scope, nol accessor | `app/Models/User.php` (49 baris, habis) |
| `Database\Factories\UserFactory` | `name` fake, `email` unique safeEmail, `email_verified_at = now()`, `password = Hash::make('password')`, `remember_token`; state `unverified()` | `database/factories/UserFactory.php:20-45` |
| `Database\Seeders\DatabaseSeeder` | `run()` hanya berisi komentar `// User::factory(10)->create();` → **tidak menyemai apa pun** | `database/seeders/DatabaseSeeder.php:14-18` |
| Model lain | Tidak ada | `ls app/Models` → `User.php` |

Konsekuensinya untuk B5/B8: belum ada satu pun model domain, belum ada `HasMany`/`BelongsTo`, dan belum ada akun development yang bisa dipakai PIC untuk login. Semua itu harus dibuat di fase fondasi, bukan oleh PIC fitur.

---

## 5. Konfigurasi persistence (matrix)

| Concern | Config default (`env()` fallback) | Nilai `.env`/`.env.example` | Testing (`phpunit.xml`, forced) | Catatan |
|---|---|---|---|---|
| Koneksi DB | `sqlite` (`config/database.php:20`) | `mysql` | `mysql` + `DB_DATABASE=ikapi_marketplace_test` | `database/database.sqlite` **tidak ada**; fallback sqlite hanya jalan setelah file dibuat |
| Session | `database` (`config/session.php:21`), tabel `sessions` (`:89`), lifetime 120 (`:35`), encrypt false (`:50`) | `file` | `array` | Tabel `sessions` sudah ada tapi **tidak dipakai** selama `SESSION_DRIVER=file` |
| Cache | `database` (`config/cache.php:18`), tabel `cache` | `file` | `array` | Tabel `cache`/`cache_locks` tersedia tapi idle |
| Queue | `database` (`config/queue.php:16`) | `sync` | `sync` | Tabel `jobs`/`job_batches`/`failed_jobs` idle |
| Broadcast | `log` | `log` | `null` | — |
| Mail | `log` | `log` + 3 override mailer (`MAIL_PASSWORD_RESET_MAILER`, `MAIL_PUBLISHER_APPROVAL_MAILER`, `MAIL_ACCOUNT_STATUS_MAILER` hanya ada di `.env.example`) | `array` | Key mail itu sisa stack lama; tidak ada class `App\Mail\*` di repository |

Implikasi: aplikasi **tidak butuh tabel** untuk berjalan hari ini (`file`/`sync`). Begitu B6 (auth) memakai session/database atau B8 butuh queue, driver harus diganti dan tabel yang sudah ada langsung terpakai — tidak perlu migration baru untuk itu.

---

## 6. Matriks entitas kandidat (bahan B2, **bukan** ERD final)

Setiap baris punya bukti kebutuhan dari frontend/fixture yang benar-benar ada. Nama tabel & tipe kolom **sengaja tidak ditetapkan** (wewenang B2).

| Candidate entity | Supporting requirement (bukti) | Required by PIC | Data responsibility | Dependencies | Existing schema | Open questions |
|---|---|---|---|---|---|---|
| User / identity | `ikapi_buyer_session_demo`, `ikapi_admin_session_demo`, `ikapi_publisher_session_demo` (role demo); `config/auth.php` guard `web` → `User`; `users` migration | Semua (Fadli utama) | Identitas, email, password, role/status akun | Auth (B6/B7) | ✅ `users` | Satu user bisa punya >1 role? Role sebagai kolom atau tabel terpisah? |
| Buyer profile | `resources/data/ikapi/profile.json` (`fullName,email,phone,avatarUrl,categories`); `resources/views/buyer/account/profile.blade.php`; key `ikapi_user_profile` | Fadli | Nama, telepon, avatar, preferensi kategori | User | ❌ | Profil = kolom `users` atau tabel `buyer_profiles`? |
| Reading preferences | `ikapi_reading_prefs_demo` (`resources/js/ikapi/p6/auth/onboarding.js:13`) | Fadli | Preferensi bacaan hasil onboarding | User | ❌ | Disimpan per user atau per browser? |
| Publisher profile | `publisher.json` → `SAVED_PROFILE` (`name, pic, email, phone, address, member`); `ikapi_publisher_application_demo` (`register.js:207`) | Dimas (profil), Devina (verifikasi) | Identitas penerbit, nomor anggota IKAPI, PIC, alamat | User | ❌ | Akun penerbit = role di `users` atau entitas terpisah? |
| Publisher verification/application | `resources/js/ikapi/p6/auth/publisher-status.js` (state `pending/approved/rejected` + alasan penolakan); `admin.json` `BASE_USERS` berisi penerbit | Devina | Status pengajuan, riwayat review, alasan | Publisher profile, Admin | ❌ | Siapa yang menyetujui, apakah butuh audit trail? |
| Publisher bank account | `publisher.json` → `SAVED_BANK`, `BASE.bank/bankName/holder/masked`; `finance.js` `state.hasBank` | Dimas, Lydia | Rekening tujuan pencairan (data sensitif) | Publisher, withdrawal | ❌ | Enkripsi/masking wajib; siapa boleh melihat nomor penuh? |
| Book | `books.json` array 27 (`id,slug,title,author,publisher,category,price,cover,detail,year,sources`); `catalog.json` `facets` | Dimas (kelola), Vayola (katalog), Lydia (pengawasan) | Judul, penulis, harga, sampul, status terbit | Publisher, category | ❌ | Harga & kepemilikan file e-book disimpan di mana? |
| Category | `catalog.json` `facets.categories`; `home.json` `categories[5]` | Vayola, Lydia | Taksonomi kategori | Book | ❌ | Satu buku multi-kategori? |
| Book assets/file | `public/assets/ikapi/covers/*`; `reader.json` `pages` (4 halaman contoh, teks asli di Blade) | Falih (reader), Vayola (preview) | File/isi buku yang dilindungi | Book, library | ❌ | File privat disimpan di mana? (risiko exposure, lihat doc 13) |
| Cart item | `resources/views/buyer/checkout/cart.blade.php` (markup statis `data-price`); `cart.js` menghitung total dari DOM, **0 localStorage** | Falih | Item keranjang per user | User, Book | ❌ | Keranjang tamu vs login? (tidak ada persistence sama sekali saat ini) |
| Order | `orders-p6.json` (`id,date,status,books,subtotal,total,paymentMethod`), `orders.json`, `publisher.json` `BASE_ORDERS[5]` | Ghazy (status), Aprila (riwayat), Devina (invoice) | Nomor pesanan, item snapshot, total, status | Cart, Payment, User | ❌ | Satu pesanan boleh multi-penerbit? |
| Order item snapshot | `orders-p6.json` → `books[]` per order | Ghazy | Harga & judul saat transaksi (agar perubahan harga tidak mengubah histori) | Order, Book | ❌ | — |
| Payment / payment attempt | `cart.js` (`selectPaymentMethod`, `setDemoPaymentStatus`, 7 metode: QRIS, BCA/Mandiri/BNI/BRI VA, ShopeePay, kartu); status `berhasil/menunggu/gagal/kedaluwarsa` | Ghazy | Metode, status, waktu, referensi gateway | Order | ❌ | Perlu percobaan pembayaran berulang & idempotency? |
| Library ownership | `library/index.js` (`data-purchased`, `data-status`); `ikapi_reader_bookmarks` | Devina (perpustakaan), Falih (reader) | Hak baca per user per buku, sumber (beli) | Order/Payment, Book | ❌ | Hak diberikan saat status apa? Bisa dicabut? |
| Reader state | `reader.json` `pages`/`bookmarks`; key `ikapi_reader_settings`, `ikapi_reader_bookmarks`, `ikapi_reader_pos_laskar_aksara`; `reader.js` | Falih, Aprila (pencarian perpustakaan) | Posisi baca, bookmark, preferensi tampilan | Library ownership | ❌ | Bookmark per buku (key saat ini hardcode 1 buku)? |
| Book view history | Tidak ditemukan implementasi aktif; `HANDOFF_SESSION.md` §4B menyebut section “Terakhir Dilihat” **dihapus** dari katalog; PIC Vayola ditugaskan “riwayat dilihat” | Vayola | Riwayat lihat buku per user | User, Book | ❌ | Requirement vs implementasi bertentangan — perlu keputusan produk |
| Review | `reviews.json` array 2; key `ikapi_user_review_history`, `ikapi_rating_*`; `reviews/index.js` (edit/hapus); `admin.json` `BASE_REPORTS/BASE_RECORDS` | Falih (ulasan), Dimas (balasan), Lydia (moderasi) | Rating, teks, status moderasi | Library/Order (hak ulasan) | ❌ | Siapa yang boleh menulis ulasan? |
| Review reply | `admin.json` `BASE_RECORDS`; `publisher/reviews` view | Dimas | Balasan penerbit per ulasan | Review, Publisher | ❌ | Satu balasan per ulasan? |
| Report / moderation action | `ikapi_comment_reports_demo`, `ikapi_book_reports_demo`, `ikapi_discussion_reports_demo`; `admin.json` `BASE_REPORTS`, `BASE_CATALOG` | Lydia | Laporan konten, keputusan moderasi | Review/Community/Comment | ❌ | Siapa boleh menindak; apakah hapus atau sembunyikan? |
| Community | `community-seed.json` `communities[3]` (`id,name,status,focus`); key `ikapi_communities_demo` | Tanpa PIC eksplisit (lihat doc 12) | Direktori komunitas, status aktif | — | ❌ | **Kepemilikan domain belum ditetapkan** |
| Membership | `ikapi_community_memberships_demo`; `community-core.js` (`isMember`, `persistMembership`) | tanpa PIC | Anggota komunitas | User, Community | ❌ | Join butuh persetujuan? |
| Topic | `community-seed.json` `topics[6]`; key `ikapi_community_topics_demo` | tanpa PIC | Diskusi per komunitas | Community, User | ❌ | — |
| Reply (nested) | `community-seed.json` `replies[8]`; key `ikapi_community_replies_demo`; `community/reply.blade.php` | tanpa PIC | Balasan bertingkat | Topic, User | ❌ | Kedalaman nesting? |
| Comment reaction | `ikapi_comment_reactions_demo` (`buyer/detail.js:35`) | tanpa PIC | Like/reaksi komentar | Review/Comment | ❌ | — |
| Agenda event / news article | `agenda.json` (`events[3]`, `articles[3]`), `agenda-detail.json` (`ev-1..ev-3`) | Lydia (agenda/berita), Aprila | Jadwal, lokasi, artikel | — | ❌ | Event butuh registrasi peserta? |
| Publisher earnings | `publisher.json` `BASE.{available,pending,net}`; `finance.js` | Dimas, Lydia | Pendapatan per penerbit dari transaksi | Order, Payment | ❌ | Kapan pendapatan diakui; fee platform? |
| Withdrawal request | `publisher.json` `BASE.withdrawals` (`WDR-2026-00xx`, status `proses/selesai`), `finance.js` (`MIN_WITHDRAWAL = 100000`, `state.available -= amount`) | Dimas (ajukan), Lydia (proses), Aprila (status) | Pengajuan, status, bukti transfer | Earnings, Bank account, Admin | ❌ | Syarat minimum, fee, penolakan? |
| Admin audit record | `admin.json` `BASE.activity`, `BASE_TX`; `ikapi_admin_session_demo` | Devina (status akun), Lydia (moderasi/pencairan) | Jejak tindakan admin | User | ❌ | Wajib untuk pencairan? |
| Invoice | `resources/views/publisher/invoice.blade.php` (satu layout, data dari fixture) | Devina | Snapshot invoice penjualan | Order | ❌ | PDF server atau cetak browser? |
| Notification/mail | `.env.example` 3 mailer key; tidak ada `App\Mail`/`App\Notifications` | Tidak ada | Email reset/approval/status | — | ❌ | Siapa pemilik requirement email? |

---

## 7. Hal yang **tidak** diputuskan B1

Ditegaskan agar B2 tidak menganggapnya sudah final: nama tabel final, tipe kolom, enum, strategi FK/cascade, indexing, dan normalisasi. Yang disediakan B1 hanya **bukti kebutuhan** (kolom “Existing schema” dan “Supporting requirement” di atas).

## 8. Pertanyaan yang memblokir desain B2

Detail lengkap ada di `13-business-rules-and-security.md`; ringkas untuk database:

1. Satu user boleh lebih dari satu role (pembeli + penerbit)?
2. Penerbit harus `approved` sebelum menjual buku (dan sebelum mendapat akses portal)?
3. Satu pesanan boleh berisi buku dari beberapa penerbit?
4. Harga buku disimpan sebagai snapshot di order item atau dibaca ulang?
5. Kapan hak baca (library ownership) dibuat — saat order dibuat, saat pembayaran sukses, atau manual admin?
6. Apakah pembayaran bisa dicoba ulang; bagaimana status kedaluwarsa ditangani?
7. Apakah ada biaya layanan/potongan dan siapa yang menetapkannya?
8. Apakah akun nonaktif masih bisa login/read?
9. Apakah domain Komunitas Literasi (komunitas, topik, balasan, laporan) milik PIC mana?
10. Apakah “riwayat dilihat” benar-benar requirement (implementasi prototype-nya sudah dihapus)?