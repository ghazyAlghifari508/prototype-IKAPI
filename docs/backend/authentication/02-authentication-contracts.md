# B6 / 02 — Authentication Contracts

Kelas aktual yang tersedia setelah B6 (bukan usulan).

---

## 1. `App\Http\Requests\Auth\LoginRequest`

| Item | Nilai |
|---|---|
| Extends | `Illuminate\Foundation\Http\FormRequest` |
| Dipakai oleh | `Auth\LoginController@store` (semua portal) |
| Konstanta | `MAX_ATTEMPTS = 5` |

### Input

| Field | Aturan | Sumber tepercaya |
|---|---|---|
| `email` | required, string, email, ≤255; dinormalisasi lowercase+trim | form |
| `password` | required, string, ≤1024; tidak dinormalisasi | form |
| `remember` | boolean (dari checkbox) | form |
| `portal` | nullable, `in:admin` | form (hanya konteks role) |
| `next` | nullable, string, ≤2048 | query/form (disaring ulang) |

### Method

| Method | Semantik |
|---|---|
| `authorize(): bool` | selalu true (guest route) |
| `prepareForValidation(): void` | normalisasi email, boolean remember, portal, next |
| `rules(): array` | aturan di atas |
| `static throttleKey(Request $r): string` | `lower(email)|ip` — dipakai limiter & reset |
| `authenticate(): void` | `Auth::attempt(email, password, status=active[, role=admin])`; gagal → `ValidationException` generik |

### Output / kegagalan

- Sukses: user terautentikasi pada guard `web`; tidak mengembalikan nilai.
- Gagal kredensial: `ValidationException` key `email`, pesan `Email atau kata sandi tidak sesuai.` → redirect back dengan errors; tidak ada session.
- Gagal validasi: error per field (mis. email wajib/format).
- Throttled: middleware mengembalikan **429** sebelum request mencapai controller.

---

## 2. `App\Http\Controllers\Auth\LoginController`

| Method | Signature | Perilaku |
|---|---|---|
| `store` | `store(LoginRequest $request): RedirectResponse` | authenticate → clear limiter (hashed key) → `session()->regenerate()` → redirect role-aware |
| `destroy` | `destroy(Request $request): RedirectResponse` | `Auth::guard('web')->logout()` → `session()->invalidate()` → `session()->regenerateToken()` → redirect `home` |

Private helpers: `redirectPath()`, `publisherHome()`, `safeNext()`.

### Redirect matrix

| Kondisi | Tujuan |
|---|---|
| `next` valid dan role-compatible | `next` |
| Admin | `route('admin.dashboard')` |
| Publisher approved | `route('publisher.dashboard')` |
| Publisher lain | `route('publisher.status')` |
| Buyer | `route('library')` |

### Failure behavior

Tidak ada fallback demo/dummy. Bila database gagal, exception framework muncul sebagai error 500 sesuai environment (tidak ada fake-success).

---

## 3. Rate limiter

| Item | Nilai |
|---|---|
| Nama | `login` |
| Registrasi | `App\Providers\AppServiceProvider::configureRateLimiting()` |
| Key | `lower(email)|client IP` |
| Batas | 5 percobaan / menit (teknis, bukan aturan bisnis) |
| Middleware | `throttle:login` pada `POST /masuk` |
| Reset sukses | controller menghapus key internal (`md5('login'.$key)` — konvensi hashing Laravel 13 `ThrottleRequests`) |
| Error | HTTP 429 |

Catatan: penghapusan key bergantung pada detail framework (`ThrottleRequests::$shouldHashKeys`). Diuji perilakunya; jika framework berubah, tes throttle akan gagal.

---

## 4. Trusted identity

| Sumber | Dipakai? |
|---|---|
| Session guard `web` | **Ya** — satu-satunya sumber |
| `Auth::attempt` hasil query DB | **Ya** |
| `portal=admin` | Hanya mempersempit role yang diminta; bukan identitas |
| `role`/`status`/`user_id` body | **Diabaikan** (diuji) |
| localStorage / demo session | Tidak dibaca endpoint auth |

---

## 5. Batas operasi reusable

| Kapabilitas | Provider | Consumer |
|---|---|---|
| Verifikasi kredensial + sesi | B6 (`LoginRequest`/`LoginController`) | Semua form login |
| Identitas request | Laravel (`$request->user()`) | Semua PIC |
| Otorisasi role/ownership | **B7** | Semua PIC |
| Registrasi | Fadli (PIC) | — |
| Reset password penuh | Fadli (PIC) | — |
| Verifikasi email | Fadli (PIC) | — |
| Akun development | B8 | Semua PIC |