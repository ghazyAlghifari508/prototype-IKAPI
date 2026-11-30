# B1 HANDOFF — Entry Point untuk Phase B2

Branch: `feature/backend-foundation` (dibuat dari `3768905`, = `main`/`prototype-only` saat audit).
Commit saat audit: `376890546999d08441f2b2c1c9b6adb278bfaa5f`.
Fase ini **audit-only**: tidak ada source code, migration, dependency, atau route aplikasi yang diubah.

---

## A. Audit summary

Aplikasi adalah **frontend-only prototype** hasil migrasi HTML → Blade (P05–P11), berjalan di Laravel 13.42.0 + PHP 8.4 + Tailwind 4 + Vite 6 + JavaScript vanilla. 44 route produk melayani 78 view Blade, tetapi **tidak ada satu pun halaman yang membaca/menulis database**:

- Data halaman = fixture JSON (`resources/data/ikapi`, 17 file) melalui `App\Support\Fixtures`.
- State interaktif = `localStorage` (22 key) melalui `window.IkapiDemo` + modul per halaman, dengan banyak modul memanggil `localStorage` langsung.
- Autentikasi, role, pembayaran, pencairan, dan moderasi = **simulasi browser**, tanpa middleware, tanpa route POST, tanpa CSRF.
- Database hanya berisi 3 migration skeleton (9 tabel: users/password_reset/sessions/cache/cache_locks/jobs/job_batches/failed_jobs) dan **tidak dipakai** oleh satu pun halaman.
- Test: 2 file contoh (1 feature `GET /`, 1 unit tautologis).

Kesiapan backend: **fondasi belum ada**; yang ada adalah kontrak data non-formal (fixture + localStorage) yang harus dipetakan ke schema.

---

## B. Verified technical baseline

| Item | Nilai | Bukti |
|---|---|---|
| Framework | Laravel 13.42.0 | `artisan --version`; `composer.lock` |
| PHP | `^8.4` (terpasang 8.4.27) | `composer.json`; `php -v` |
| Frontend | Blade 78 view, Tailwind 4 (4.3.5), Vite 6.4.6, JS vanilla 54 modul, Alpine terpasang tapi tidak dipakai | `package-lock.json`; `resources/js/app.js:12-18` |
| Database | MySQL (`DB_CONNECTION=mysql`), DB `ikapi_marketplace` + `ikapi_marketplace_test`, 9 tabel, 3 migration batch 1 | `.env`, `phpunit.xml`, `information_schema` |
| Auth | Tidak ada (demo `AuthDemoController` + localStorage) | `bootstrap/app.php`; `07-auth-and-access-audit.md` |
| Payment | Tidak ada Midtrans; overlay Snap tiruan, 7 metode, 4 status visual | `08-payment-domain-audit.md` |
| Routes | 50 total (44 produk + 6 proof `ui/*`), semua `GET` | `route:list --except-vendor` |
| Controllers | 5 + base (Admin, AuthDemo, BuyerPages, Community, Publisher) | `app/Http/Controllers` |
| Models | 1 (`User`), tanpa relasi | `app/Models` |
| Seeders | `DatabaseSeeder` kosong | `database/seeders` |
| Branch | 10 branch lokal + 10 remote, semua pada commit yang sama | `git branch -a` |

---

## C. Requirement coverage

- **46 UC tercatat**, 0 duplikat. **45 memiliki definisi individual** di `docs/spec/SCENARIO USE CASE_TERBARU.docx`; **UC-46 tidak** (`Individual use case definition unavailable`, hanya ada di `USE CASE.drawio`).
- **42 UC punya permukaan frontend** (termasuk UC-09 yang hanya punya tombol tanpa state); **3 UC tanpa implementasi sama sekali**: UC-22 (invoice pembeli), UC-27 (riwayat dilihat), UC-46 (kelola agenda admin). **3 konflik**: UC-20 (4 skala vs 1 bintang), UC-40 (email/log approval belum ada), UC-45 (pengunggah bukti — UI menyebut penerbit).
- **Fitur di luar 46 UC**: Komunitas Literasi (5 halaman + 6 key), onboarding preferensi, chatbot widget, favorit, admin dashboard, admin kelola komunitas, FAQ bantuan.
- PIC resmi: 8 nama, 6/6/6/6/5/5/6/6 UC (lihat `03-use-case-mapping.md`, `09-cross-domain-dependencies.md`).

---

## D. Candidate data domains

Urutan berdasarkan bukti kebutuhan (bukan ERD final): **identity & role**, **profil pembeli**, **profil & rekening penerbit**, **pengajuan/verifikasi penerbit**, **buku & kategori (+file)**, **keranjang**, **order + order item**, **payment attempt**, **kepemilikan perpustakaan**, **reader state/bookmark**, **ulasan + balasan**, **laporan/moderasi**, **komunitas/topik/balasan/membership**, **agenda & artikel**, **pendapatan penerbit**, **pencairan + bukti**, **audit admin**, **invoice**, **riwayat dilihat (belum jelas)**.

Rincian kolom “Existing schema / Open questions” ada di `06-database-foundation-audit.md` §6 (31 baris kandidat).

---

## E. Cross-domain dependencies

Rantai paling menentukan: **identity → katalog → keranjang → order/payment → {library, riwayat, invoice, penjualan penerbit → pencairan}**; **ulasan → balasan penerbit → moderasi**; **komunitas → moderasi**. 30 dependency dipetakan dengan tipe (`SCHEMA/IDENTITY/DATA/BUSINESS_LOGIC/UI/EXTERNAL/INTEGRATION`) di `09-cross-domain-dependencies.md`. Titik blocking terbesar: order/payment (Ghazy) menahan 5 PIC.

---

## F. Existing schema constraints

- Hanya 3 migration skeleton; **satu-satunya model adalah `User`** (fillable name/email/password, cast `email_verified_at`, `password => hashed`).
- Tidak ada FK constraint sama sekali; `sessions.user_id` pun tanpa FK.
- Tabel `sessions`, `cache`, `jobs` sudah ada tetapi idle (`file`/`file`/`sync`).
- Local DB konsisten: 3 baris migration, 9 tabel, tanpa tabel sisa stack lama.
- `users` saat ini hanya `id,name,email,email_verified_at,password,remember_token,timestamps` — semua kolom profil/role/status belum ada.
- ERD lama (16 tabel) **tidak lengkap** untuk requirement: tidak ada cart, payment attempt, withdrawal, laporan, artikel, harga buku, topik/balasan komunitas.

---

## G. Shared ownership requirements

Wajib diputuskan/diatur sebelum paralel:

| Area | Fakta | Rekomendasi |
|---|---|---|
| `routes/web.php` | Satu file untuk 50 route, dipakai 8 PIC | Pecah per domain di B3 |
| `BuyerPagesController` | 11 method milik 5 PIC | Pecah per domain |
| `cart.blade.php` + `cart.js` | Keranjang (Falih) & pembayaran (Ghazy) dalam satu file | Pisahkan partial + modul JS |
| `demo/state.js` | 21 key lintas domain | Ganti bertahap; jangan tambah key |
| `app/Models/User.php` | Dipakai Fadli, Devina, Dimas | B5 menetapkan relasi inti lebih dulu |
| Migration/seeder/config/dependency | Lintas fase | Hanya owner fondasi |
| Komunitas | Tanpa PIC | Tetapkan pemilik sebelum B2 |
| `resources/js/app.js` | Satu entry untuk 54 modul | Multi-entry per halaman di B3 |

28 baris lengkap + level risiko ada di `10-shared-file-conflict-risks.md`.

---

## H. Open business decisions

Wajib sebelum desain tabel terkait (detail + bukti di `12-requirement-gaps.md`, `13-business-rules-and-security.md`):

1. **G-01** Pemilik domain Komunitas Literasi (memblokir tabel komunitas).
2. **BR-01/G-27** Satu akun satu role vs multi-profil (memblokir struktur identity).
3. **G-12/BR-15** Satu order boleh lintas penerbit? (memblokir order + split pendapatan).
4. **G-13/BR-22** Service fee/potongan: ada? berapa? (UI “Gratis” vs invoice 10%).
5. **G-06/BR-28** Ulasan 4 skala (dokumen) vs 1 bintang (UI).
6. **G-07/BR-37** Siapa mengunggah bukti transfer — admin atau penerbit.
7. **BR-04/G-26** Efek akun nonaktif & verifikasi email pada login.
8. **BR-20** Retry pembayaran: order sama atau order baru.
9. **G-24** Refund/pembatalan: ada atau tidak.
10. **BR-43** Pendaftaran event oleh pembeli.
11. **G-05/UC-27** Apakah “riwayat dilihat” masih requirement.
12. **G-17** Entitas ERD tanpa permukaan (`PENULIS`, `PUSAT_BANTUAN_PEMBELIAN`).
13. **G-04/UC-22** Invoice pembeli: sama dengan invoice penerbit atau halaman baru.

---

## I. B2 instructions

Baca dalam urutan ini: `06` (schema aktual) → `03` (46 UC) → `07`/`08` (auth & payment) → `09` (dependency) → `13` (aturan bisnis) → `12` (gap) → `02` (sumber requirement).

Kerjakan B2 hanya untuk **desain**:

1. Putuskan model identity (role vs profil per peran) berdasarkan BR-01 & ERD.
2. Rancang tabel untuk **semua kandidat domain di §D**, termasuk yang tidak ada di ERD (cart, payment attempt, withdrawal, laporan, artikel, topik/balasan).
3. Tentukan snapshot harga di order item, status enum, dan relasi kepemilikan buku.
4. Tandai tabel yang **diblokir keputusan** (§H) alih-alih menebak.
5. Buat ERD baru + data dictionary + matriks relasi; jangan menulis migration (itu B4).
6. Hormati constraint: MySQL 8.4, tanpa Docker, tanpa framework tambahan.

Jangan: mengubah UI, menjalankan migration, atau mengimplementasikan auth/payment.

---

## J. Phase readiness

**READY FOR B2 WITH NON-BLOCKING OPEN QUESTIONS.**

Alasan berbasis bukti:

- Baseline teknis, route, seluruh view, state, dan schema aktual sudah terverifikasi (doc 01, 04, 05, 06).
- Seluruh 46 UC sudah dipetakan; 45 berdefinisi, 1 ditandai tidak tersedia.
- Kandidat entitas + dependency + risiko konflik tersedia.
- Pertanyaan terbuka (§H) **tidak menghalangi** B2 memulai identity, katalog, order/payment, library, review, publisher, dan withdrawal: B2 dapat merancang struktur umum lalu menandai kolom/enum yang menunggu keputusan.
- **Pengecualian yang perlu diperhatikan:** tabel **komunitas** dan **earnings/pencairan** bergantung pada keputusan G-01 dan G-13; B2 boleh menunda keduanya tanpa menahan domain lain.

Tidak ada blocker environment: DB lokal bersih, CI siap, dependency terpasang. Tidak dilanjutkan ke B2 tanpa instruksi eksplisit.