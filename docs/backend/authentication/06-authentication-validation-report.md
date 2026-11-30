# B6 / 06 — Authentication Validation Report

---

## 1. Hasil eksekusi

| Check | Command/metode | Hasil | Bukti |
|---|---|---|---|
| Auth feature tests | `php artisan test tests/Feature/Auth` | **Passed** | 34 test, 163 assertion |
| Full suite | `php artisan test` | **Passed** | 108 test, 765 assertion |
| PHPStan (auth scope, level 7) | `vendor/bin/phpstan analyse app/Http/Requests/Auth app/Http/Controllers/Auth app/Providers/AppServiceProvider.php app/Models/PublisherProfile.php` | **Passed (0 error)** | Setelah anotasi `@property PublisherStatus` |
| Pint | `vendor/bin/pint --test ...auth files...` | **Passed** | Formatting bersih |
| Blade compile | `php artisan view:cache` | **Passed** | Semua template (termasuk dua form login) terkompilasi |
| Route registration | feature test + `route:list` inspection | **Passed** | `login.store`/`logout` terdaftar sekali |
| Test DB isolation | `tests/TestCase` guard | **Verified** | Hanya `*_test` di 127.0.0.1/localhost |
| Test cache/session isolation | `phpunit.xml` | **Fixed & verified** | `CACHE_STORE=array`, `SESSION_DRIVER=array` dipaksa (`force="true"`) |

---

## 2. Test yang dibuat

| File | Cakupan |
|---|---|
| `AuthenticationTest.php` | render form + CSRF, login buyer, remember-me, kredensial salah (5 variasi), pesan generik, akun inactive/suspended, publisher pending/approved, admin portal (buyer/publisher ditolak), role body diabaikan, redirect aman, user_id body ditolak |
| `LoginRateLimitingTest.php` | 5 gagal → 429, isolasi per identifier, expiry 61 detik, clear setelah sukses |
| `LogoutTest.php` | logout authenticated, invalidasi session + regenerate token, guest ditolak, GET ditolak (405), remember-me berakhir |
| `AuthenticationSecurityTest.php` | CSRF di grup web, middleware route, regenerasi session ID, password tidak masuk session, hash + no double-hash, password broker/provider/tabel, cookie http_only/same_site |

Tidak ada test yang hanya memeriksa keberadaan class.

---

## 3. Database & environment

- MySQL 8.4.3, DB test `ikapi_marketplace_test`, `RefreshDatabase`.
- Guard `tests/TestCase`: menolak jika nama DB bukan `*_test` atau host bukan localhost.
- Ditemukan saat B6: `CACHE_STORE`/`SESSION_DRIVER` dari `.env` bocor ke test (file cache), membuat throttle tersimpan antar-run. `phpunit.xml` kini memaksa `array` untuk cache, session, mail, queue, broadcast.

---

## 4. Batas pengujian

| Item | Status | Alasan |
|---|---|---|
| CSRF runtime rejection (POST tanpa token) | **Not executed** | Laravel testing mem-bypass CSRF (`runningUnitTests`); hanya konfigurasi middleware yang diperiksa |
| Browser QA / visual | **Not executed** | Di luar B6; tidak diklaim |
| Pengiriman email | **Not executed** | `MAIL_MAILER=array` |
| Full forgot/reset password | **Not implemented** | PIC Fadli |
| Registrasi/verifikasi email | **Not implemented** | PIC Fadli |
| Otorisasi admin/portal | **Not implemented** | B7 |
| HTTPS/secure cookie produksi | **Not executed** | Deployment B10 |
| Throttle multi-instance | **Not executed** | Store lokal; butuh cache bersama |

---

## 5. Known limitation yang terdokumentasi

- Counter throttle dihapus memakai key internal framework (`md5('login'.$key)`); bergantung Laravel 13. Perilaku diuji, bukan API publik.
- Publisher pending dapat login dan diarahkan ke halaman status; halaman/route penerbit belum terlindungi sampai B7.
- Akun nonaktif ditolak saat login, tetapi sesi yang sudah berjalan belum diputus (B7/D-15).
- `next` yang menunjuk halaman demo diizinkan bila role-compatible; B7 tetap wajib melindungi target.