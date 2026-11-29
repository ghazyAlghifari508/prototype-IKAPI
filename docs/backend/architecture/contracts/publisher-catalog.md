# Contracts — Publisher & Catalog

Domain D3 (Dimas/Devina) dan D4 (Dimas tulis, Vayola baca, Lydia moderasi).
Skema: `publisher_profiles`, `publisher_verifications`, `publisher_bank_accounts`, `books`, `categories`, `book_categories`.

---

## C-03 — PublisherProfileAndApproval

| Field | Isi |
|---|---|
| **Contract ID** | C-03 |
| **Status** | Final |
| **Provider** | D3 — Dimas (data), Devina (keputusan) |
| **Consumers** | D4, D7 (nama penerbit di snapshot), D10, Admin |
| **Purpose** | Profil penerbit, rekening, dan keputusan verifikasi dengan histori |

**Inputs (registrasi/profil):** `publisher_name`, `pic_name`, `phone`, `address`, `ikapi_member_number`, `logo` (opsional), `bank_name`, `account_number`, `account_holder`.
**Inputs (keputusan):** `publisher_profile_id`, `decision` (approved|rejected), `reason` (wajib bila rejected).
**Outputs:** `publisher_profile_id`, `slug`, `status`, `approved_at`, `eligible` (approved && user active), entri `publisher_verifications`.
**Preconditions:** registrasi → user role publisher; keputusan → admin.
**Authorization:** pemilik mengubah data sendiri; admin memutuskan; nomor rekening hanya pemilik + admin proses pencairan.
**Invariants:**
- Approval terpisah dari `users.status` (D-04).
- Histori verifikasi append-only; status saat ini di `publisher_profiles.status`.
- Rekening disimpan terenkripsi; hanya masked yang ditampilkan ke UI.
- `publisher_profiles.user_id` unik (1:1).
**Transitions:** pending→approved/rejected; rejected→pending (ajukan ulang) — B2 `07` §2.
**Data written:** `publisher_profiles`, `publisher_verifications`, `publisher_bank_accounts`, `admin_audit_logs`.
**Side effects:** notifikasi email (deferred G-11); akses portal penerbit aktif setelah approved (B7).
**Transaction boundary:** keputusan = status + verifikasi + audit dalam satu transaksi. Registrasi = profil + bank (bank opsional) dalam satu transaksi.
**Concurrency:** keputusan bersamaan → conditional update `WHERE status='pending'`.
**Idempotency:** keputusan yang sama tidak menambah histori ganda (guard status).

**Failure:** `403` bukan admin/pemilik; `409` status sudah diputuskan; `422` data rekening tidak valid.
**Error semantics:** Blade flash + redirect; JSON `409` untuk konflik state.
**Recovery:** admin dapat mengulang keputusan setelah status kembali `pending`.

**Independent development:** seeder 3 penerbit (pending/approved/rejected) + rekening.
**Tests:** approve/reject menulis histori & audit; penerbit pending tidak bisa akses portal; rekening terenkripsi.
**Phase:** PIC (butuh B5/B6/B7).

**Change approval:** Dimas + Devina + Fadli (role) + Lydia (pencairan).

---

## C-04 — CatalogQuery

| Field | Isi |
|---|---|
| **Contract ID** | C-04 |
| **Status** | Final |
| **Provider** | D4 — Vayola (query publik), Dimas (data) |
| **Consumers** | D5 Cart, D6 Checkout, D8 Library, D9 Reviews, publik |
| **Purpose** | Satu sumber data buku untuk seluruh portal |

**Business operation:** membaca daftar/detail buku, menentukan apakah buku dapat dibeli, dan harga server saat ini.

**Inputs**

| Field | Type | Required | Trusted source |
|---|---|---|---|
| `slug` / `book_id` | string/bigint | salah satu | request |
| `category_ids[]`, `publisher_id`, `q`, `sort`, `page` | — | tidak | request tervalidasi |
| `include_unpublished` | bool | tidak | **hanya admin** |

**Outputs:** `book_id`, `slug`, `title`, `author_name`, `price` (integer IDR), `discount_percent`, `effective_price`, `cover_path`, `preview_path`, `publisher_profile_id`, `publisher_name`, `categories[]`, `status`, `purchasable` (bool), `reason_unavailable`.

**Preconditions:** tidak ada untuk publik.
**Authorization:** publik hanya `status='published'`; admin dapat melihat semua; penerbit dapat melihat miliknya lewat C-05.
**Invariants:**
- Harga yang dikembalikan selalu dari DB (`books.price`, `discount_percent`), bukan input klien.
- `purchasable` = `status='published'` **dan** `file_path` ada **dan** harga valid.
- Buku `taken_down`/`archived` tidak muncul di katalog publik, tetapi tetap dapat ditelusuri dari order lama.
**Transitions:** mengikuti `books.status` (B2 `07` §3) — C-04 hanya membaca.
**Data read:** `books`, `book_categories`, `categories`, `publisher_profiles`.
**Data written:** tidak ada.
**Side effects:** tidak ada.
**Transaction boundary:** read-only.
**Concurrency:** tidak ada.
**Idempotency:** read idempoten.

**Failure:** `404` slug tidak ada/tidak tampil; `409` buku tidak purchasable (dipakai cart/checkout).
**Retry:** aman.

**Independent development:** seeder 12 buku published + kategori/penerbit, 2 draft, 1 taken_down.
**Tests:** hanya published tampil; harga dari server; taken_down tidak purchasable; snapshot order tidak berubah saat harga berubah (test C-09).
**Phase:** PIC Vayola (publik), Dimas (data).

**Change approval:** Vayola + Ghazy + Falih + Devina (konsumen harga/katalog).

---

## C-05 — PublisherBookManagement

| Field | Isi |
|---|---|
| **Contract ID** | C-05 |
| **Status** | Final |
| **Provider** | D4 — Dimas |
| **Consumers** | C-04, C-06, Admin |
| **Purpose** | CRUD buku milik penerbit + upload aset |

**Inputs:** `title`, `author_name`, `description`, `price`, `discount_percent` (0–100), `isbn`, `page_count`, `category_ids[]`, `cover` (image), `preview` (file), `ebook` (PDF), `status` (draft|published).
**Outputs:** `book_id`, `slug`, path aset, status.
**Preconditions:** role publisher, `publisher_profiles.status='approved'`, `users.status='active'`.
**Authorization:** hanya buku milik `publisher_profile` sendiri (`can:update`).
**Invariants:** `books.publisher_profile_id` tidak dapat diubah setelah dibuat; harga integer; file e-book ke **disk privat**; perubahan harga tidak mengubah `order_items` historis.
**Transitions:** draft↔published; published→taken_down hanya admin (C-06); archived oleh pemilik/admin.
**Data written:** `books`, `book_categories`, storage (disk privat untuk file).
**Side effects:** file lama diganti → hapus file lama; perubahan status memengaruhi katalog (query otomatis).
**Transaction boundary:** DB record + path aset dalam satu transaksi; upload file sebelum commit, hapus file bila transaksi gagal (compensating).
**Concurrency:** update bersamaan → last-write-wins per field; tidak ada lock.
**Idempotency:** tidak idempoten penuh (create), update idempoten secara efek.

**Failure:** `403` bukan pemilik; `422` validasi file/harga; `409` buku `taken_down` tidak bisa di-publish sendiri (harus admin).
**Error semantics:** Blade flash; JSON `422/409`.
**Recovery:** draft ulang; file baru menggantikan lama.

**Independent development:** seeder buku milik penerbit yang login.
**Tests:** ownership, file privat, validasi diskon, publish/unpublish.
**Phase:** PIC Dimas.

**Change approval:** Dimas + Vayola + Lydia (moderasi) + Falih (aset baca).

---

## C-06 — CatalogModeration

| Field | Isi |
|---|---|
| **Contract ID** | C-06 |
| **Status** | Final |
| **Provider** | D4 — Lydia |
| **Consumers** | C-04, C-05, D9 (laporan buku) |
| **Purpose** | Take down / restore buku dan catat keputusan |

**Inputs:** `book_id`, `target_status` (taken_down|published), `reason` (wajib untuk take down).
**Outputs:** status baru, entri audit.
**Preconditions:** actor admin.
**Authorization:** role admin.
**Invariants:** take down **tidak** menghapus entitlement pembeli lama (B2 §3.2); order historis tidak berubah; alasan tersimpan di audit.
**Transitions:** published→taken_down; taken_down→published; (archived = keputusan pemilik/admin terpisah).
**Data written:** `books.status`, `admin_audit_logs`.
**Side effects:** buku hilang dari katalog publik seketika; notifikasi penerbit (deferred).
**Transaction boundary:** status + audit atomik.
**Concurrency:** conditional update pada status lama.
**Idempotency:** mengulang take down tidak menambah entri audit ganda (guard state).

**Failure:** `403` bukan admin; `409` transisi tidak sah.
**Independent development:** seeder buku bermasalah (draft/taken_down).
**Tests:** katalog publik mengikuti status; entitlement tetap; audit tercatat.
**Phase:** PIC Lydia.

**Change approval:** Lydia + Dimas + Vayola.