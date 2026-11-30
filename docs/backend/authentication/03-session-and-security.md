# B6 / 03 — Session & Security

---

## 1. Password hashing

| Item | Implementasi |
|---|---|
| Cast | `User::$casts['password'] = 'hashed'` (B5) |
| Perilaku | `Hash::make` saat nilai bukan hash; nilai yang sudah hash **tidak** di-hash ulang (`Hash::isHashed` + `verifyConfiguration`) |
| Verifikasi | `Auth::attempt` → `Hash::check` oleh framework |
| Algoritma | default Laravel (bcrypt, `BCRYPT_ROUNDS` dari env; test = 4) |
| Plaintext | tidak pernah disimpan; test memeriksa raw column ≠ plaintext |
| Serialization | `password`, `remember_token` hidden (B5) |

Test menutup double-hash: factory dengan nilai `Hash::make(...)` tetap dapat diverifikasi.

---

## 2. Session configuration (existing)

| Setting | Nilai | Bukti |
|---|---|---|
| Driver | `env('SESSION_DRIVER')` — dev `file`, test `array` | `config/session.php`, `.env`, `phpunit.xml` |
| Lifetime | 120 menit (default) | `config/session.php` |
| `http_only` | `true` | `config/session.php` |
| `same_site` | `lax` | `config/session.php` |
| `secure` | `env('SESSION_SECURE_COOKIE')` — kosong di local (HTTP) | `config/session.php` |
| `encrypt` | `false` (default) | `config/session.php` |

Produksi wajib menetapkan `SESSION_SECURE_COOKIE=true` dan HTTPS (B10). B6 tidak mengubah APP_KEY, domain, atau driver.

---

## 3. Session fixation & invalidation

| Aksi | Implementasi |
|---|---|
| Login sukses | `$request->session()->regenerate()` (setelah credential verified) |
| Logout | `Auth::guard('web')->logout()` → `session()->invalidate()` → `session()->regenerateToken()` |
| Data session | hanya guard/identifier + flash; tidak ada password/hash/token sensitif |
| Remember me | didukung (`Auth::attempt(..., true)`), cookie recaller framework; logout menghapusnya |

Test: ID session berubah setelah login; isi session tidak memuat password; token CSRF berubah setelah logout; GET `/keluar` tidak diizinkan (405).

---

## 4. Login rate limiting

| Item | Nilai |
|---|---|
| Nama | `login` |
| Key | `lower(email)|client IP` |
| Limit | 5 percobaan/menit |
| Middleware | `throttle:login` pada `POST /masuk` |
| Reset | sukses login menghapus counter (controller) |
| Error | HTTP **429**, tanpa sesi, tanpa info akun |
| Store | cache default; test dipaksa `array` per test |

Threshold adalah keputusan teknis (bukan business requirement). Untuk deployment multi-instance, cache bersama (Redis/database) diperlukan; file cache hanya cocok single-instance.

---

## 5. CSRF

- Grup `web` memuat `Illuminate\Foundation\Http\Middleware\PreventRequestForgery` (nama CSRF di Laravel 13).
- `POST /masuk` dan `POST /keluar` berada di grup `web`; tidak ada pengecualian CSRF.
- Form Blade memakai `@csrf`.
- Test memeriksa konfigurasi middleware; **penolakan runtime tanpa token tidak diuji** karena environment test Laravel melewati verifikasi CSRF (`runningUnitTests()`). Ini batas pengujian yang dicatat, bukan klaim bahwa CSRF sudah diuji end-to-end.

---

## 6. Safe redirect

`next` diterima hanya bila lolos semua aturan:

- string, panjang ≤2048;
- diawali `/` tetapi bukan `//`;
- tanpa `\` dan karakter kontrol;
- `parse_url` valid tanpa `scheme`/`host`;
- `/admin` hanya untuk role admin; `/penerbit` hanya untuk publisher/admin.

Selain itu memakai default role. Redirect eksternal dan protocol-relative diuji ditolak.

---

## 7. Password broker

| Item | Nilai |
|---|---|
| Broker | `Password::broker('users')` dapat di-resolve |
| Provider | `users` → `App\Models\User` |
| Tabel token | `password_reset_tokens` (migration framework B4) |
| Expiry | 60 menit (default config) |
| Throttle | 60 detik (default) |

B6 **tidak** menambahkan route/controller reset password; flow penuh tetap Fadli (PIC). Email tidak dikirim pada test (`MAIL_MAILER=array`).

---

## 8. Email verification

- Kolom `users.email_verified_at` tersedia (B4) dan cast `datetime` (B5).
- `User` **tidak** mengimplementasikan `MustVerifyEmail`; tidak ada middleware `verified`.
- Requirement verifikasi belum final untuk semua role; tidak dipaksakan di B6.
- Compatibility dicatat; implementasi penuh (notification, signed route) menjadi pekerjaan PIC setelah keputusan.

---

## 9. Logging & error handling

- Kredensial gagal → pesan validasi generik; tidak ada log password.
- Tidak ada tabel log autentikasi baru (tidak ada schema disetujui).
- Exception database mengikuti handler Laravel/environment; tidak ada fake-success.
- 429 ditangani middleware; tidak membocorkan keberadaan akun.

---

## 10. Keterbatasan keamanan yang tersisa

| Item | Status |
|---|---|
| Enforcement akun nonaktif pada sesi berjalan | **B7** (D-15) |
| Proteksi route portal (`auth`, `role`, `active`, publisher approved) | **B7** |
| Policy ownership (order, entitlement, invoice) | **B7** |
| CSRF runtime test | tidak dijalankan (test env bypass) |
| HTTPS/secure cookie | konfigurasi deployment B10 |
| 2FA/OTP | belum requirement |