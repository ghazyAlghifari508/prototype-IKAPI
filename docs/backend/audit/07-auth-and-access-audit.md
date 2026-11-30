# B1 / 07 — Authentication & Authorization Audit

Fase: **B1 (audit-only)**. Tidak ada auth/middleware/policy yang dibuat.

---

## 1. Ringkasan

Aplikasi saat ini **tidak memiliki autentikasi atau otorisasi di sisi server**. Semua 50 route adalah `GET` dan publik. “Login” adalah simulasi browser: `localStorage` + redirect. Role (pembeli / penerbit / admin) hanya penanda di payload demo dan tidak pernah diperiksa server.

Bukti kunci:

| Fakta | Bukti |
|---|---|
| Tidak ada middleware terdaftar | `bootstrap/app.php:13-15` → `withMiddleware(function (Middleware $middleware) { // })` kosong |
| Tidak ada route POST/PUT/DELETE | `grep "Route::post\|Route::put\|Route::delete\|Route::resource" routes/` → kosong; `route:list` 50/50 `GET` |
| Tidak ada `@csrf` / form method POST | `grep "@csrf\|method=\"post\"" resources/views` → kosong; semua `<form>` tanpa `action` dan di-`preventDefault()` di JS |
| Tidak ada `Auth::` / guard usage | `AuthDemoController` docblock: “No Laravel Auth, no password hashing, no mail, no OTP, no database and no middleware” (`app/Http/Controllers/AuthDemoController.php:8-16`) |
| Login menerima kredensial apa pun | `resources/js/ikapi/p6/auth/login.js:63` komentar: “every email/password combination is accepted” |
| Admin login menerima apa pun | `resources/js/ikapi/p9/login.js:64-70` (`validate()` selalu `true`), lalu `localStorage.setItem('ikapi_admin_session_demo', …)` dan `location.href = '/admin'` |

---

## 2. Flow aktual per fitur autentikasi

| Fitur | Perilaku aktual | Lokasi | Role/akses server |
|---|---|---|---|
| Registrasi pembeli | Validasi field + cek email duplikat **hardcode** (`DUPLICATE_EMAIL = 'redaksi@kiblatbuku.co.id'`), lalu info “Pendaftaran tersimpan pada prototype ini.” — **tidak menyimpan apa pun**, tidak redirect | `resources/js/ikapi/p6/auth/register.js:24,124-215` | Tidak ada |
| Registrasi penerbit | Wizard 3 langkah, draft di memori (`pubDraft`), submit menulis `ikapi_publisher_application_demo` (status `pending`) lalu redirect `/status-pendaftaran-penerbit` | `register.js:84-87` | Tidak ada |
| Login pembeli/penerbit | Pilih role (`?role=`), submit apa pun valid; lookup `DEMO_ACCOUNTS` hanya untuk menentukan landing; tulis `ikapi_buyer_session_demo` (dan `ikapi_publisher_session_demo` bila role penerbit) | `login.js:15-20,63-72,130-140` | Tidak ada |
| Login admin | Submit apa pun valid; tulis `ikapi_admin_session_demo` (`role: 'admin', preview: true`) lalu buka `/admin` | `p9/login.js:64-98` | Tidak ada |
| Logout | **Tidak ada.** “Keluar Akun” adalah anchor biasa ke route `login`; session demo tetap tersimpan | `resources/views/buyer/account/profile.blade.php:94,156-157`; `.../help.blade.php:94,156`; `publisher-status.js:208` | Tidak ada |
| Lupa kata sandi | Hanya toast + timer; tidak mengirim apa pun | `resources/js/ikapi/p6/auth/forgot-password.js` (setTimeout/toast, tanpa fetch) | Tidak ada |
| Verifikasi email | Hanya toast/timer; tidak ada token/endpoint | `resources/js/ikapi/p6/auth/verify-email.js` | Tidak ada |
| Onboarding preferensi | 4 langkah; simpan `ikapi_reading_prefs_demo` | `resources/js/ikapi/p6/auth/onboarding.js:13` | Tidak ada |
| Status pendaftaran penerbit | Tiga state `pending/approved/rejected` dibaca dari `ikapi_publisher_application_demo` + `ikapi_publisher_status_preview`; `?sesi=aktif` & `?akses=blokir` hanya mengubah tampilan | `resources/js/ikapi/p6/auth/publisher-status.js:16-23,50-75` | Tidak ada |
| Persetujuan penerbit | Tidak ada aksi admin yang menyimpan status; baris penerbit berasal dari fixture `admin.json` `BASE_USERS`; halaman admin tidak menulis localStorage | `resources/views/admin/users.blade.php`; `resources/js/ikapi/p9/users.js` (0 `localStorage`) | Tidak ada |
| Aktivasi/nonaktivasi akun | Tidak ada implementasi; hanya label status di fixture | `admin.json` `BASE_USERS` (`status` kosong), `views/admin/users.blade.php` | Tidak ada |
| Session | Disimpan di `localStorage` browser; server tetap stateless, `SESSION_DRIVER=file` | `resources/js/ikapi/demo/session.js:21-38`; `.env` | Tidak ada |
| Route protection | Tidak ada. Portal penerbit (`/penerbit/*`) dan admin (`/admin/*`) dapat dibuka langsung tanpa login | `routes/web.php:84-128` | Tidak ada |

### 2.1 “Guard” yang ada hanya di browser dan tidak dipakai halaman produk

`resources/js/ikapi/demo/session.js` menyediakan `publisherPortalBlocked()` dan `adminPortalBlocked()`, tetapi satu-satunya pemanggil adalah halaman proof-of-pipeline `ui/foundation` (`resources/views/foundation.blade.php:206,210`). Tidak ada halaman `/penerbit/*` maupun `/admin/*` yang menjalankan guard ini. Guard penerbit di prototype (`access-guard.js`) dan admin (`admin-guard.js`) **tidak ikut termigrasi** sebagai penegakan.

---

## 3. Role & access matrix

Kolom “Current enforcement” menunjukkan kondisi hari ini; kolom terakhir adalah kebutuhan backend (bukan implementasi B1).

| Feature | Guest | Buyer | Publisher | Admin | Additional conditions | Current enforcement | Required backend enforcement |
|---|---|---|---|---|---|---|---|
| Beranda, katalog, detail buku, preview | ✅ | ✅ | ✅ | ✅ | — | Tidak ada | Publik; katalog hanya buku berstatus terbit |
| Keranjang (`/keranjang`) | ✅ | ✅ | ✅ | ✅ | — | Tidak ada | Milik user login (B7), atau guest-cart terpisah |
| Checkout & pembayaran | ✅ (GET) | ✅ | ✅ | ✅ | — | Tidak ada | Wajib login + order milik sendiri; harga dihitung server |
| Riwayat pesanan (`/akun/pesanan`) | ✅ | ✅ | ✅ | ✅ | — | Tidak ada | Hanya pesanan milik user |
| Perpustakaan (`/akun/perpustakaan`) | ✅ | ✅ | ✅ | ✅ | — | Tidak ada | Hanya buku yang dimiliki user |
| Reader (`/akun/perpustakaan/{book}/baca`) | ✅ | ✅ | ✅ | ✅ | — | Tidak ada | Wajib login + ownership + file dilindungi |
| Ulasan (`/akun/ulasan`) | ✅ | ✅ | ✅ | ✅ | “sudah membeli” belum dicek | Tidak ada | Hanya penulis ulasan; syarat pembelian (B13/business rule) |
| Profil & pengaturan | ✅ | ✅ | ✅ | ✅ | — | Tidak ada | Hanya profil sendiri |
| Agenda, berita | ✅ | ✅ | ✅ | ✅ | — | Tidak ada | Publik |
| Komunitas: baca | ✅ | ✅ | ✅ | ✅ | — | Tidak ada | Publik (atau login, keputusan produk) |
| Komunitas: join/topic/reply/report | ✅ | ✅ | ✅ | ✅ | identitas dari session demo | Tidak ada | Login + membership; report rate-limited |
| Onboarding, bantuan, chatbot | ✅ | ✅ | ✅ | ✅ | — | Tidak ada | Preferensi hanya milik user |
| Portal penerbit (dashboard, buku, pesanan, keuangan, ulasan, pengaturan, invoice) | ✅ | ✅ | ✅ | ✅ | — | Tidak ada | Role `publisher` + status `approved` + hanya data penerbit sendiri |
| Status pendaftaran penerbit | ✅ | ✅ | ✅ | ✅ | — | Tidak ada | Hanya pengajuan milik user |
| Admin: login | ✅ | ✅ | ✅ | ✅ | — | Tidak ada | Kredensial admin; 2FA belum ditentukan |
| Admin: dashboard, pengguna, katalog, moderasi, monitoring, pencairan, komunitas | ✅ | ✅ | ✅ | ✅ | — | Tidak ada | Role `admin`; audit trail untuk aksi |

**Semua baris berstatus “tidak ada enforcement”.** Tidak ada satu pun role yang benar-benar dicek di server.

---

## 4. Ownership requirement yang harus ada di B7

| Requirement | Bukti kondisi saat ini | Prioritas |
|---|---|---|
| Pembeli hanya melihat pesanannya | `/akun/pesanan` membaca `orders-p6.json` yang sama untuk semua pengunjung (`BuyerPagesController@orders`) | Tinggi |
| Penerbit hanya mengelola bukunya | `/penerbit/buku` menampilkan `publisher.json` tunggal untuk siapa pun (`PublisherController@books`) | Tinggi |
| Pembaca hanya membuka buku yang dimiliki | Reader dapat dibuka tanpa login untuk slug apa pun yang ada di fixture (`BuyerPagesController@reader` hanya `abort_if($row === null)`) | Kritis |
| Admin hanya menjalankan aksi administratif | Semua aksi admin adalah DOM-only, tidak ada otorisasi | Tinggi |
| Invoice hanya untuk penerbit terkait | `/penerbit/invoice/{order?}` menerima order id apa pun dan tetap menampilkan sheet yang sama | Tinggi |
| Ulasan hanya oleh pembeli yang berhak | Tidak ada pengecekan pembelian; `ikapi_user_review_history` bisa ditulis siapa pun di browser | Sedang |

---

## 5. Temuan keamanan (verified vs potential)

| # | Temuan | Klasifikasi | Bukti |
|---|---|---|---|
| A1 | Login menerima kredensial apa pun dan menandai user login | **Verified** | `login.js:63-72`; `p9/login.js:64-70` |
| A2 | Role & identitas disimpan di `localStorage` dan bisa diedit user | **Verified** | `demo/session.js:21-38`; `state.js` `ikapi_buyer_session_demo` |
| A3 | Portal penerbit & admin bisa diakses tanpa login | **Verified** | Semua route `GET` publik; tidak ada middleware (`bootstrap/app.php`) |
| A4 | Logout tidak menghapus session demo | **Verified** | `profile.blade.php:94` link biasa; tidak ada kode `removeItem` pada logout |
| A5 | Reader dapat diakses tanpa kepemilikan buku | **Verified** | `BuyerPagesController@reader`; tidak ada pemeriksaan lisensi; modal `#modal-unlicensed` hanya disembunyikan (`reader.js:346`) |
| A6 | Tidak ada CSRF (karena tidak ada form POST) — belum menjadi celah karena belum ada endpoint tulis | Verified (kondisi), **potential** saat endpoint tulis ditambahkan | `grep @csrf` kosong |
| A7 | Email duplikat dicek dengan nilai hardcode, bukan data user | Verified (demo) | `register.js:24` |
| A8 | Data sensitif (rekening penerbit) ditampilkan dengan masking hanya di UI | Verified di frontend; **potential** exposure saat backend dibuat | `publisher.json` `BASE.masked`; `p8/finance.js` `state.hasBank` |
| A9 | Tidak ada rate limiting login | **Potential** (belum ada endpoint) | — |
| A10 | Riwayat pesanan/perpustakaan yang nanti tersedia di server berisiko IDOR bila memakai id mentah | **Potential** | Route reader memakai `{book}` bebas |

Catatan: A1–A5 adalah perilaku **demo yang disengaja** (setiap controller/docblock menyatakannya), bukan bug yang tersembunyi. Ditulis di sini karena begitu backend aktif, pola ini menjadi risiko nyata jika tidak diganti.

---

## 6. Konfigurasi auth yang sudah tersedia (belum dipakai)

| Item | Nilai | Bukti |
|---|---|---|
| Default guard | `web` (driver `session`, provider `users`) | `config/auth.php:18-45` |
| Provider | `eloquent` → `App\Models\User` | `config/auth.php:64-67` |
| Password broker | table `password_reset_tokens` | `config/auth.php:95-98` |
| Tabel sesi | `sessions` (ada di migration) | `database/migrations/0001_01_01_000000_create_users_table.php` |
| Driver sesi runtime | `file` (B6 harus memutuskan `database`/`file`) | `.env`; `config/session.php:21` |

Artinya: fondasi Laravel untuk auth **sudah tersedia dan tinggal dipakai**; tidak perlu memasang Breeze/Fortify (dan B1 §3.2 melarang instalasi package).

---

## 7. Kebutuhan B6/B7 (rekomendasi, bukan implementasi)

1. **B6:** aktifkan guard `web`, form POST dengan CSRF, hashing password (`User` sudah cast `hashed`), verifikasi email, reset password via broker, 3 role dasar (kolom/relasi ditentukan B2).
2. **B6:** ganti seluruh penulisan `localStorage` session (`ikapi_buyer_session_demo`, `ikapi_admin_session_demo`, `ikapi_publisher_session_demo`) dengan session server; pertahankan redirect `?next=` yang sudah di-allow-list (`demo/session.js:15`, `login.js:11-17`).
3. **B7:** middleware `auth` + role/status (`publisher approved`, `admin`), policy ownership untuk order/library/reader/review/invoice, dan guard untuk portal penerbit/admin yang saat ini hanya ada di `demo/session.js:40-53`.
4. **B7:** definisikan logout yang benar (invalidate session + regenerate token) — saat ini tidak ada.
5. **B6/B7:** tentukan perilaku akun nonaktif (belum ada requirement; lihat `13-business-rules-and-security.md`).

Tidak ada satupun di atas yang boleh dikerjakan pada B1.