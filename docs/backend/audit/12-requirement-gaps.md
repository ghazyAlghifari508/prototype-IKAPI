# B1 / 12 — Requirement Gaps & Unassigned Features

Fase: **B1 (audit-only)**. Setiap baris punya bukti; tidak ada gap yang dikarang.

Klasifikasi blocking: `Blocking for B2` / `Blocking for later foundation phase` / `Blocking for specific PIC` / `Non-blocking` / `Requires product/team decision`.

---

## 1. Gap register

| Gap ID | Feature/requirement | Issue | Evidence | Impact | Blocking phase | Proposed resolution | Decision required |
|---|---|---|---|---|---|---|---|
| **G-01** | **Komunitas Literasi** (direktori, profil, ruang diskusi, topik, balasan, laporan, membership) | Tidak ada UC, tidak ada PIC pada pembagian resmi | 5 route `/komunitas*` (`routes/web.php:67-78`); 5 view; `p6/community-core.js` 2489 baris; 6 key localStorage; ERD hanya `KOMUNITAS` + `ANGGOTA_KOMUNITAS` | Domain tanpa owner; B2 tidak bisa menetapkan tabel; Lydia memoderasi data yang tak bertuan | **Blocking for B2** | Pemilik menunjuk PIC (Lydia paling dekat karena moderasi) atau menyatakan domain di luar B1–B12 | **Ya — penetapan PIC** |
| **G-02** | UC-25 (Agenda & Berita) | Dua PIC pada scope resmi: Lydia (agenda/berita) dan Aprila (agenda & berita) | `p1.md` §7 dua kolom scope | Dua PIC bisa menulis halaman/controller yang sama | Requires product/team decision | Tetapkan pemilik halaman (`buyer/agenda`) vs pemilik data admin | Ya |
| **G-03** | UC-46 (Kelola Agenda & Berita admin) | Definisi individual tidak ada; tidak ada route/view admin | DOCX berakhir di UC-45; `USE CASE.drawio` `uc_admin_manage_events`; tidak ada `/admin/agenda` | Lydia tidak punya spesifikasi CRUD | **Blocking for specific PIC** | Minta dokumen/hasil wawancara, atau definisikan bersama PIC | Ya |
| **G-04** | UC-22 (Unduh invoice pembelian) | Tidak ada route/tombol; teks halaman justru menolak unduhan | `buyer/orders/index.blade.php:283`; tidak ada route invoice buyer | Devina tidak bisa mulai | Blocking for specific PIC | Konfirmasi apakah invoice pembeli = invoice penerbit (`publisher/invoice`) atau halaman baru | Ya |
| **G-05** | UC-27 (Riwayat buku terakhir dilihat) | Section dihapus dari katalog; tidak ada implementasi | `HANDOFF_SESSION.md` §4B; grep `recently` kosong | Vayola punya UC tanpa UI | Requires product/team decision | Konfirmasi apakah UC ini masih berlaku | Ya |
| **G-06** | UC-20 (4 skala ulasan) | Frontend hanya 1 bintang + teks | `partials/buyer/books/rating.blade.php`; grep `ekspektasi/manfaat/repeat` kosong | Schema & UI ulasan bisa salah bentuk | **Blocking for B2** | Putuskan: 4 dimensi (dokumen) atau 1 rating (UI sekarang) | Ya |
| **G-07** | UC-45 (Unggah bukti transfer) | Dokumen: admin mengunggah; UI: “diunggah penerbit” | `admin/payouts.blade.php:217` vs DOCX §45.1 | Alur & hak akses file berbeda | Blocking for specific PIC (Lydia/Dimas) | Konfirmasi siapa pengunggah bukti (dan apakah kedua arah didukung) | Ya |
| **G-08** | UC-09 (Menambahkan ke keranjang) | Tombol ada, tetapi tidak ada state/endpoint; keranjang statis | `cart.blade.php:99,127`; `cart.js` 0 localStorage; tidak ada route POST | Falih & Ghazy tidak punya sumber cart nyata | **Blocking for B2/B3** | Schema cart + kontrak “add to cart” di B2/B3 | Tidak (teknis) |
| **G-09** | Onboarding preferensi bacaan | Tidak ada UC, tidak ada PIC; menyimpan `ikapi_reading_prefs_demo` | `auth-demo/onboarding.blade.php`; `p6/auth/onboarding.js:13`; UC list tidak memuat | Preferensi bisa hilang saat migrasi state | Requires product/team decision | Tentukan pemilik (Fadli paling dekat) atau hapus | Ya |
| **G-10** | Chatbot (UC-26) | Perilaku “cerdas” tidak dispesifikasikan (AI? rules? katalog?) | `p6/help/chatbot.js`; rekomendasi hardcode di view | Fadli tidak tahu target implementasi | Blocking for specific PIC | Tentukan: rule-based rekomendasi dari katalog atau layanan eksternal | Ya |
| **G-11** | Notifikasi email (reset sandi, approval penerbit, status akun) | Tidak ada class `App\Mail`/`App\Notifications`; tidak ada PIC | `.env.example` 3 key mailer; UC-40 langkah 5 & UC-03 butuh email | Fitur email tidak bisa direncanakan | Blocking for later foundation (B6) | Tentukan PIC (Fadli/B6) + strategi queue | Ya |
| **G-12** | Satu pesanan lintas penerbit | Tidak dijelaskan di dokumen; fixture mengizinkan | `orders-p6.json` `IKP-20261105-019` punya 2 buku; `publisher.json` `BASE_ORDERS` | Struktur `ORDER`/`DETAIL_ORDER` + split pendapatan | **Blocking for B2** | Putuskan: satu order satu penerbit, atau item lintas penerbit dengan split | Ya |
| **G-13** | Biaya layanan / potongan | Proposal: “service fee apabila disepakati”; UI: “Gratis” | PDF proposal §5; `cart.blade.php:169-170`; `publisher.json` `net` vs `available` | Perhitungan pendapatan penerbit | **Blocking for B2** | Tetapkan ada/tidak fee & besarannya | Ya |
| **G-14** | Registrasi & approval penerbit lintas PIC | UC-28 (Fadli: daftar) dan UC-40 (Devina: approve) satu alur | `register.js:84-87`; `admin/users.blade.php` | Dua PIC menyentuh entitas yang sama | Blocking for specific PIC | Kontrak B3: Fadli menulis pengajuan, Devina mengubah status | Tidak (koordinasi) |
| **G-15** | Admin kelola komunitas | Halaman `/admin/komunitas` tidak tercakup scope Lydia (moderasi) | `admin/communities.blade.php`; `p9/communities.js` | Aksi admin atas komunitas tanpa PIC | Requires product/team decision | Ikutkan ke G-01 | Ya |
| **G-16** | Schema belum lengkap | ERD tidak punya tabel cart, payment attempt, withdrawal, report, artikel berita, harga/diskon buku | `docs/spec/ERD.drawio`/`SKEMA RELASI.drawio` (16 tabel); UC-09/13/36/42/46/32 | B2 tidak bisa sekadar menerjemahkan ERD | **Blocking for B2** | B2 merancang tabel tambahan berbasis UC + audit ini | Tidak (analisis) |
| **G-17** | Entitas tanpa permukaan | `PENULIS` dan `PUSAT_BANTUAN_PEMBELIAN` ada di ERD; tidak ada UI/UC/PIC | ERD/Skema Relasi | B2 bisa membuat tabel yang tak dipakai | Non-blocking (evaluasi B2) | Putuskan: implementasi atau tandai out-of-scope | Ya (produk) |
| **G-18** | Dashboard admin | Tidak ada UC/scope eksplisit untuk dashboard admin (hanya monitoring UC-43) | `admin/dashboard.blade.php` (KPI hardcode) | KPI dashboard tidak punya requirement | Non-blocking | Turunkan dari UC-43 atau tandai presentational | Ya (ringan) |
| **G-19** | Ubah kata sandi | Tidak ada UC untuk change password (hanya lupa sandi UC-03 & login) | `buyer/account/settings.blade.php` form `change-password-form` | Fadli/B6 harus menebak | Blocking for later foundation (B6) | Sertakan ke B6 sebagai fitur akun standar | Ya (ringan) |
| **G-20** | Favorit/wishlist | UC-23 menyebut favorit; tidak ada key storage favorit | `library/index.blade.php` `data-favorite`; `library/index.js` hanya `dataset` | Favorit hilang saat refresh; tidak bisa dimigrasi | Blocking for specific PIC (Devina) | Tetapkan tabel/kolom favorit di B2 | Tidak (teknis) |
| **G-21** | Isi buku & halaman | Reader hanya 1 buku, 4 halaman, total 268 hardcode | `resources/data/ikapi/reader.json`; `reader.js:13` | Data buku nyata dibutuhkan sebelum integrasi reader | Blocking for specific PIC (Falih/Dimas) | B2: struktur file & halaman; B8: data contoh | Tidak (teknis) |
| **G-22** | Upload file buku (PDF/cover) | Tidak ada strategi storage di dokumen/repo | UC-32; `FILESYSTEM_DISK=local`; tidak ada disk privat khusus | Risiko file e-book terekspos publik | **Blocking for B2/B3** | Tentukan disk privat + URL bertoken (B2/B3) | Ya (arsitektur) |
| **G-23** | Kode metode pembayaran | 7 metode hardcode (termasuk `credit_card`) tanpa definisi kanal resmi | `cart.blade.php:274-338` | Pemetaan ke Midtrans belum jelas | Blocking for specific PIC (Ghazy) | Tetapkan daftar kanal yang diaktifkan | Ya |
| **G-24** | Refund / pembatalan | Tidak ditemukan di dokumen mana pun | grep `refund`/`pembatalan` di `docs/spec` → tidak ada alur refund | Ketidakjelasan alur uang | Requires product/team decision | Nyatakan tidak ada refund, atau definisikan | Ya |
| **G-25** | Alamat pada profil pembeli | UC-03 menyebut “alamat”; prototype menghapus field alamat | `HANDOFF_SESSION.md` §4L; `profile.blade.php` tanpa alamat | Schema profil bisa kelebihan/kurang | Blocking for B2 (ringan) | Konfirmasi apakah alamat diperlukan | Ya |
| **G-26** | Akun nonaktif | UC-40 menyebut aktif/nonaktif; tidak ada definisi efek login | `admin/users.blade.php` toggle; `config/auth.php` tanpa aturan | B6/B7 butuh aturan | Blocking for B6 | Tetapkan: nonaktif tidak bisa login & akses ditolak | Ya |
| **G-27** | Multi-role satu akun | ERD memisahkan profil per peran 1:1; tidak ada pernyataan boleh/tidak | ERD relasi `AKUN_LOGIN`–profil; session demo memakai `role` tunggal | Keputusan schema user | **Blocking for B2** | Putuskan: satu akun satu peran atau multi-profil | Ya |
| **G-28** | Batas waktu & pengingat pembayaran | Dokumen 24 jam + pengingat 1 jam; UI teks statis | DOCX §14.1; `cart.blade.php:245` | Butuh scheduler/queue | Blocking for specific PIC (Ghazy) | Tetapkan nilai & mekanisme (job) | Ya (nilai) |

---

## 2. Fitur di luar cakupan 46 UC (inventaris)

| Fitur | Bukti | Status |
|---|---|---|
| Komunitas Literasi (semua subdomain) | 5 view + `p6/community-core.js` | Di luar UC; lihat G-01 |
| Onboarding preferensi bacaan | `auth-demo/onboarding.blade.php` | Di luar UC; G-09 |
| Chatbot widget global | `chatbot-widget.js` dimuat di 5 halaman | UC-26 ada, tetapi widgetnya fitur UI tambahan |
| Bantuan akun (FAQ) | `buyer/account/help.blade.php` + `faq.json` | Tidak ada UC khusus bantuan; tercakup UC-26 secara longgar |
| Favorite buku di perpustakaan | `library/index.blade.php` | UC-23 menyebut favorit; G-20 |
| Admin dashboard | `admin/dashboard.blade.php` | G-18 |
| Admin kelola komunitas | `admin/communities.blade.php` | G-01/G-15 |
| Monitoring global | `admin/monitoring.blade.php` | UC-43 (Lydia) |
| Riwayat dilihat | tidak ada implementasi | UC-27; G-05 |
| Penulis (author) sebagai pengguna | ERD `PENULIS`; frontend hanya nama penulis di buku | G-17 |
| Pusat bantuan pembelian (komplain) | ERD `PUSAT_BANTUAN_PEMBELIAN`; tidak ada UI | G-17 |

---

## 3. Ringkasan prioritas keputusan

**Wajib sebelum B2 (schema):** G-01, G-06, G-08, G-12, G-13, G-16, G-22, G-27.
**Wajib sebelum B6/B7:** G-11, G-19, G-26.
**Milik PIC (bisa paralel):** G-03, G-04, G-10, G-21, G-23, G-28.
**Keputusan produk ringan:** G-02, G-05, G-09, G-15, G-17, G-18, G-24, G-25.

Tidak satu pun gap di atas diselesaikan pada B1; semuanya didokumentasikan agar B2 tidak menebak.