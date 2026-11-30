# B2 / 01 — Database Design Principles

Fase: **B2 (design-only)**. Tidak ada migration, model, enum PHP, atau perubahan database runtime.
Baseline: `docs/backend/audit/` (B1, commit `0aff4158`). Branch: `feature/backend-foundation`.

---

## 1. Konteks dan ruang lingkup

Satu aplikasi Laravel, satu database bisnis (`ikapi_marketplace`), MySQL 8.4, Eloquent sebagai target implementasi. Delapan PIC memakai schema yang sama; local development memakai database independen per anggota.

Prinsip utama: **satu sumber kebenaran per entitas bisnis**. Tidak ada tabel terpisah per PIC untuk pesanan, pembayaran, invoice, perpustakaan, atau penjualan.

---

## 2. Konvensi wajib

| Aspek | Konvensi | Catatan |
|---|---|---|
| Nama tabel | plural `snake_case` | `books`, `order_items`, `publisher_earnings` |
| Nama kolom | `snake_case` | — |
| Primary key | `id` `BIGINT UNSIGNED` auto-increment | kecuali pivot berpasangan yang tetap memakai `id` + unique composite |
| Foreign key | `singular_entity_id` | `book_id`, `publisher_profile_id`, `review_id` |
| Timestamp | `created_at`, `updated_at` | `TIMESTAMP NULL` mengikuti Laravel; kolom waktu bisnis memakai `DATETIME` |
| Uang | **integer rupiah** (`INT UNSIGNED`) | tanpa FLOAT/DOUBLE; tanpa desimal karena IDR tanpa sen (Bukti: `resources/data/ikapi/*.json` semua harga integer) |
| Persentase | `TINYINT UNSIGNED` (0–100) | diskon buku |
| Boolean | `BOOLEAN` (TINYINT(1)) | hanya flag benar-benar biner |
| Status | `VARCHAR(20)` + enum di application layer (B5) | tidak memakai `ENUM` MySQL agar transisi mudah dievolusi |
| JSON | hanya untuk payload/audit yang tidak direlasikan | bukan pengganti FK |
| Waktu | disimpan UTC; tampilan Asia/Jakarta | Laravel `APP_TIMEZONE=UTC` (rekomendasi B10) |
| Identifier bisnis | kolom terpisah dari PK | `orders.reference`, `payments.merchant_reference` |
| Soft delete | **tidak** dipakai global | lifecycle via kolom status (`archived`, `taken_down`) — lihat D-23 |

---

## 3. Batasan desain (dari B1)

1. **Identity:** `users` existing dipertahankan; kolom `role` dan `status` ditambahkan secara *additive* pada B4 (Bukti: `06-database-foundation-audit.md` §4 — `users` hanya `id,name,email,email_verified_at,password,remember_token`).
2. **Harga historis:** item pesanan menyimpan snapshot (judul, harga satuan, diskon) — Bukti: ERD lama `DETAIL_ORDER.harga_satuan`, BR-10.
3. **Pembayaran ≠ pesanan:** status pembayaran dinormalisasi terpisah dari status order — Bukti: `08-payment-domain-audit.md`, UC-13/15/16.
4. **Entitlement baca:** satu tabel `book_entitlements`; tidak ada tabel `library_items` terpisah — Bukti: ERD `BOOKMARK`/`ULASAN` → `DETAIL_ORDER`, UC-23.
5. **Invoice:** diturunkan dari order + payment; tanpa tabel `invoices` — Bukti: `08` §5, B2 §16.
6. **Pendapatan penerbit:** satu baris per order item (`publisher_earnings`, unique), bukan agregat mutable.
7. **Pencairan:** snapshot rekening pada `withdrawals`; histori status tersimpan.
8. **Komunitas:** schema lengkap tetapi **provisional** karena ownership belum ditetapkan (B1 G-01).
9. **Riwayat dilihat:** **deferred** (UC-27 vs fitur yang dihapus; B1 G-05).
10. **Rentang nilai uang:** `INT UNSIGNED` maksimum ≈ 4,29 miliar rupiah — cukup untuk satu transaksi IDR; grand total finansial dihitung dari agregasi.

---

## 4. Keputusan tingkat tinggi (ringkas; detail di doc 12)

| Kode | Keputusan | Status |
|---|---|---|
| D-01 | Satu role per akun (`users.role`), profil per peran sebagai tabel 1:1 | Proposed |
| D-02 | `buyer_profiles` dan `publisher_profiles` terpisah dari `users` | Proposed |
| D-03 | Status approval penerbit pada `publisher_profiles` + histori `publisher_verifications` | Proposed |
| D-04 | Status akun (aktif/nonaktif) terpisah dari status approval penerbit | Confirmed |
| D-05 | Buku–kategori many-to-many (`book_categories`, `is_primary`) | Proposed |
| D-06 | Order 1:N payment attempts (`payments`); `merchant_reference` unik | Proposed |
| D-07 | Entitlement tunggal `book_entitlements` (user+buku unik) | Confirmed |
| D-08 | Invoice derived (tanpa tabel) | Proposed |
| D-09 | Earnings 1:1 dengan order item (unique) | Proposed |
| D-10 | Snapshot rekening pada `withdrawals` | Confirmed |
| D-11 | Ulasan: 1 rating keseluruhan + komentar; 4 dimensi **ditunda** | Requires approval |
| D-12 | Fee/platform share: kolom tersedia, nilai belum diputuskan | Requires approval |
| D-29 | Komunitas: provisional, ownership unresolved | Blocked (ownership) |

---

## 5. Yang dilarang pada fase ini

Tidak dibuat: migration PHP/SQL, model Eloquent, enum PHP, controller/service/repository, auth, middleware/policy, SDK Midtrans, perubahan route/Blade/CSS/JS/`.env`/dependency. Tidak ada eksekusi SQL yang mengubah data. Tidak ada commit/push (mengikuti B2 §3.5).

---

## 6. Konvensi penamaan identifier

| Entitas | PK internal | Identifier eksternal |
|---|---|---|
| Order | `orders.id` | `orders.reference` (`IKP-YYYYMMDD-NNN`) |
| Payment attempt | `payments.id` | `payments.merchant_reference` (dibuat server) |
| Withdrawal | `withdrawals.id` | — (bisa ditambah `reference` di B4 bila perlu) |
| Book | `books.id` | `books.slug` (URL publik) |
| Invoice | — (derived) | memakai `orders.reference` |
| Community/topic/reply | `id` | `slug` hanya untuk komunitas |

Identifier eksternal **bukan** pengganti otorisasi (B2 §8.2); ownership selalu diperiksa di B7.