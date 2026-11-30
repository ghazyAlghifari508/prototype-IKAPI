# B6 HANDOFF — Authentication Foundation → B7

Branch: `feature/backend-foundation`. Starting commit: `c97f676` (B5). Perubahan B6 belum di-commit.
Runtime: MySQL 8.4.3; DB test `ikapi_marketplace_test`.

---

## A. Phase summary

Autentikasi sesi Laravel nyata untuk semua portal: satu `POST /masuk` bersama (buyer/publisher/admin), `POST /keluar`, verifikasi kredensial via guard `web` + Eloquent provider, syarat akun `active`, portal admin wajib role `admin` persisted, rate limit 5/menit per email+IP, regenerasi session, CSRF aktif, redirect aman, password broker siap. Dua form login prototype kini memakai backend nyata tanpa redesign; demo auth lain dipertahankan untuk B9/PIC.

**34 test auth (163 assertion) lulus**; full suite **108 test / 765 assertion** lulus; PHPStan level 7 scope auth **0 error**.

---

## B. Repository state

| Item | Kondisi |
|---|---|
| Branch | `feature/backend-foundation` |
| Starting commit | `c97f676 feat(models): implement B5 Eloquent models, enums and scopes` |
| New classes | `app/Http/Requests/Auth/LoginRequest.php`, `app/Http/Controllers/Auth/LoginController.php` |
| Modified backend | `app/Providers/AppServiceProvider.php` (rate limiter), `app/Models/PublisherProfile.php` (PHPDoc `@property` saja), `routes/web.php`, `phpunit.xml` (isolasi test) |
| Modified frontend (minimal) | `resources/views/auth-demo/login.blade.php`, `resources/views/admin/login.blade.php`, `resources/js/ikapi/p6/auth/login.js`, `resources/js/ikapi/p9/login.js` |
| New tests | `tests/Feature/Auth/` (4 file) |
| Migrations | **tidak berubah** |
| Seeders/factories | **tidak berubah** |
| `docs/design/prototype-copy/` | **tidak disentuh** |
| Commit | belum dilakukan |

---

## C. Canonical authentication architecture

| Item | Nilai |
|---|---|
| Guard | `web` (driver `session`) — satu untuk semua portal |
| Provider | `eloquent` → `App\Models\User` |
| Identity | `$request->user()` / `Auth::guard('web')->user()` |
| Login | `POST /masuk` → `LoginRequest::authenticate()` → `Auth::attempt(email, password, status=active[, role=admin])` |
| Logout | `POST /keluar` → logout → invalidate → regenerateToken |
| Password verify | framework (`hashed` cast + `Hash`) |
| Session | regenerate setelah login; cookie http_only, same_site=lax |
| Rate limit | named `login`: 5/menit, key `lower(email)|ip`, clear saat sukses |
| Redirect | role-aware + `next` lokal tersaring |

---

## D. Authentication route reference

| Method | URI | Name | Middleware | Handler | Status |
|---|---|---|---|---|---|
| GET | `/masuk` | `login` | `web,guest` | `AuthDemoController@login` | Existing (+guest) |
| POST | `/masuk` | `login.store` | `web,guest,throttle:login` | `Auth\LoginController@store` | **New** |
| POST | `/keluar` | `logout` | `web,auth` | `Auth\LoginController@destroy` | **New** |
| GET | `/admin/masuk` | `admin.login` | `web,guest` | `AdminController@login` | Existing (+guest) |
| GET | `/penerbit/masuk` | `publisher.login` | `web` | `PublisherController@loginAlias` (302) | Existing |

Tidak ada route login submit kedua.

---

## E. Account eligibility

| Representasi | Nilai | Dipakai login? |
|---|---|---|
| `users.role` (`UserRole`) | buyer, publisher, admin | Portal admin mensyaratkan admin |
| `users.status` (`AccountStatus`) | active, inactive, suspended | Hanya `active` boleh login |
| `publisher_profiles.status` (`PublisherStatus`) | pending, approved, rejected | Tidak menghalangi login; menentukan redirect (approved → dashboard, lain → status) |

**Sudah ditegakkan:** status active saat login; role admin pada portal admin; role dari body diabaikan.
**Belum ditegakkan:** akun nonaktif pada sesi berjalan; role/approval untuk akses route; ownership.
**Terbuka:** D-15 (efek status akun pada sesi berjalan/invalidasi), kebijakan `rejected` untuk operasi, remember-me policy final.

---

## F. Instructions for B7

Gunakan `$request->user()` dari B6; **jangan** membuat mekanisme login kedua.

| Area | Kebutuhan |
|---|---|
| Guest-only | `login` (GET/POST), `register`, `password.request`, `admin.login`, `publisher.login` |
| Authenticated | profil, pengaturan, keranjang, pesanan, perpustakaan, reader, ulasan, onboarding |
| Active account | middleware status `active` pada route `auth`; putuskan D-15 untuk sesi berjalan |
| Buyer-only | checkout, order milik sendiri, entitlement, ulasan milik sendiri |
| Publisher-only | `/penerbit/*`: role publisher **dan** `publisher_profiles.status=approved` untuk operasi; pending hanya status page |
| Admin-only | `/admin/*` (kecuali login): role admin |
| Ownership | order buyer, entitlement user, publisher books, publisher earnings/withdrawals, invoice penerbit |
| Entitlement | reader hanya bila `BookEntitlement::active()` milik user |
| Finance | earning/withdrawal hanya milik publisher terkait; admin untuk proses |
| Admin boundary | aksi admin wajib role admin + audit (C-25) |

---

## G. Instructions for B8

Buat akun development **persisted** dengan password hash (jangan plaintext/hardcode di kode):

| Akun | role | status | Relasi |
|---|---|---|---|
| buyer aktif | buyer | active | opsional buyer profile |
| buyer kedua | buyer | active | untuk uji ownership |
| publisher approved | publisher | active | publisher_profiles approved |
| publisher pending | publisher | active | publisher_profiles pending |
| publisher kedua | publisher | active | approved, uji isolasi data |
| administrator | admin | active | — |
| user inactive | buyer | inactive | — |
| user suspended | buyer | suspended | — |

Atribut wajib: `name`, `email` unik, `password` (hash), `role`, `status`, `email_verified_at` sesuai kebutuhan. Jangan membuat akun via bypass login; gunakan factory/seeder dengan `Hash::make` (cast `hashed` aman).

---

## H. Instructions for B9

| Item | Kondisi |
|---|---|
| Form login buyer/publisher | **sudah real** (`POST /masuk`) |
| Form login admin | **sudah real** (`POST /masuk`, `portal=admin`) |
| Registrasi, forgot/reset, verifikasi, onboarding, status penerbit | masih demo |
| Header/nav buyer | belum session-aware (demo/statis) |
| Logout control (profile/help/settings/library/orders/reviews, header) | masih anchor GET ke `login` |
| `demo/state.js`, `demo/session.js`, `buyer/detail.js`, `community-core.js` | masih membaca/menulis demo |

B9 wajib: layout membaca `$request->user()`, logout memakai form POST `logout`, komunitas/registrasi memakai backend, dan baru setelah itu menghapus demo state. Jangan ekspos data sensitif ke halaman demo.

---

## I. PIC usage

| PIC | Cara memperoleh identitas | Pekerjaan tersisa |
|---|---|---|
| Fadli | `$request->user()`; `buyerProfile` | registrasi, reset password, verifikasi email, profil |
| Ghazy | `$request->user()->id` untuk buyer | checkout/payment, ownership B7 |
| Falih | `$request->user()`; `entitlements` | cart/reader/review, cek entitlement B7 |
| Dimas | `$request->user()->publisherProfile` | portal penerbit setelah middleware B7 |
| Devina | `$request->user()`; admin untuk admin | policy admin, invoice, C-24 |
| Lydia | `$request->user()` role admin | moderasi/konten |
| Vayola | publik; `$request->user()` bila personalisasi | katalog; view history deferred |
| Aprila | `$request->user()` | riwayat order/konten |

---

## J. Validation results

| Check | Hasil |
|---|---|
| Auth tests (`tests/Feature/Auth`) | **Passed** — 34 test / 163 assertion |
| Full suite | **Passed** — 108 test / 765 assertion |
| PHPStan level 7 (auth scope) | **Passed** — 0 error |
| Pint | **Passed** |
| Blade compile | **Passed** |
| Session regeneration | **Runtime tested** |
| Logout invalidation + token | **Runtime tested** |
| Rate limiting/expiry/clear | **Runtime tested** |
| Password hash/no double-hash | **Runtime tested** |
| Password broker resolve | **Runtime tested** |
| CSRF config | **Inspected** (runtime rejection not executed — test env bypass) |
| Browser/visual | **Not executed** |
| Email delivery/full reset | **Not executed/not implemented** |

---

## K. Open issues

1. **D-15**: efek `inactive/suspended` pada sesi berjalan (invalidate? middleware?) — B7.
2. **D-01**: satu role per user (schema saat ini); multi-role belum didukung.
3. Publisher approval middleware/redirect untuk operasi — B7.
4. Remember-me semantics final (checkbox default checked mengikuti prototype).
5. Email verification requirement per role belum final; `MustVerifyEmail` belum diaktifkan.
6. Throttle store file hanya cocok single-instance; produksi butuh cache bersama (B10).
7. CSRF runtime rejection belum diuji (keterbatasan test env).
8. `next` dapat menuju halaman demo role-compatible sampai B7 melindungi target.

---

## L. Readiness status

**READY FOR B7 WITH NON-BLOCKING OPEN QUESTIONS.**

Fondasi login/logout/session/throttle/hash/broker nyata dan teruji runtime di MySQL. B7 harus memakai guard `web` dan `$request->user()` yang sama, lalu menambahkan middleware/policy; tidak boleh membuat sistem autentikasi paralel.