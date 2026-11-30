# B6 / 01 — Authentication Architecture

Fase B6. Fondasi autentikasi sesi Laravel untuk seluruh portal; belum ada otorisasi resource (B7).

---

## 1. Guard & provider (existing, dipertahankan)

| Item | Nilai | Bukti |
|---|---|---|
| Default guard | `web` | `config/auth.php` |
| Driver guard | `session` | `config/auth.php` |
| User provider | `eloquent` → `App\Models\User` | `config/auth.php` |
| Tabel | `users` | B4/B5 |
| Password broker | `users` → provider `users`, tabel `password_reset_tokens` | `config/auth.php` |
| Guard tambahan | **tidak ada** | Satu guard bersama untuk buyer, publisher, admin |

Portal tidak membuat guard atau provider sendiri. Role dibaca dari `users.role` setelah kredensial diverifikasi.

---

## 2. Alur login (satu mekanisme)

```text
GET /masuk, /admin/masuk (Blade)
        |
POST /masuk   [web, guest, throttle:login]
        |
LoginRequest: normalisasi email → validasi → Auth::attempt(
    email, password, status=active [, role=admin untuk portal admin]
)
        |
gagal → ValidationException "Email atau kata sandi tidak sesuai." (tanpa session)
        |
berhasil → clear rate limiter → session regenerate
        |
redirect: next lokal yang aman & sesuai role, atau default role
```

| Langkah | Implementasi |
|---|---|
| Input | `App\Http\Requests\Auth\LoginRequest` |
| Credential verification | `Auth::attempt()` (session guard + Eloquent provider) |
| Password verification | framework (`Hash`/`hashed` cast) |
| Rate limiting | named limiter `login` (5/menit per email+IP), middleware `throttle:login` |
| Session creation | session guard, regenerate eksplisit setelah sukses |
| Error | pesan generik, status redirect back dengan `errors` |
| Logout | `POST /keluar` (`auth`): guard logout → invalidate session → regenerate token |

**Identifier:** email saja (schema tidak memiliki username). Email dinormalisasi `mb_strtolower(trim(...))`; password tidak diubah.

---

## 3. Portal context

| Entry point | Route | Konteks | Aturan |
|---|---|---|---|
| Buyer/publisher | `GET /masuk` → `POST /masuk` | tidak ada role form yang dipercaya | Semua user aktif dengan kredensial valid |
| Administrator | `GET /admin/masuk` → `POST /masuk` | hidden `portal=admin` | `Auth::attempt` mensyaratkan `role=admin` persisted |
| Publisher alias | `GET /penerbit/masuk` (302 → `/masuk?role=publisher`) | kosmetik tab | Tidak mengubah identitas |
| Admin GET | `/admin/masuk` (`guest`) | — | Hanya tamu |

`portal` hanya mempersempit role yang diminta; ia **bukan** bukti identitas. Payload `role`, `status`, `user_id` dari browser diabaikan (diuji).

---

## 4. Eligibility akun

| Aturan | Ditegakkan di | Status |
|---|---|---|
| `status=active` | `Auth::attempt` (kondisi tambahan) | **Ya** |
| `inactive/suspended` ditolak saat login | query kredensial | **Ya** (D-15 untuk efek sesi berjalan masih terbuka) |
| Publisher `pending` boleh login untuk status page | redirect `publisher.status` | **Ya** |
| Publisher `approved` → dashboard | redirect `publisher.dashboard` | **Ya** |
| Publisher `rejected` → status page | redirect `publisher.status` | **Ya** (operasi tetap B7) |
| Administrator harus role `admin` di portal admin | query kredensial | **Ya** |
| Akun di-nonaktifkan saat sesi aktif | belum ada middleware | **B7** |
| Publisher approval untuk operasi penerbit | belum ada middleware | **B7** |

Login tidak memakai `publisher_profiles.status` sebagai syarat autentikasi; approval adalah eligibility operasi, bukan identity.

---

## 5. Redirect

| Role/konteks | Default |
|---|---|
| Admin | `admin.dashboard` (`/admin`) |
| Publisher approved | `publisher.dashboard` (`/penerbit`) |
| Publisher pending/rejected/tanpa profil | `publisher.status` (`/status-pendaftaran-penerbit`) |
| Buyer | `library` (`/akun/perpustakaan`) |

`next` hanya diterima bila: string, diawali `/`, bukan `//`, tanpa `\` atau karakter kontrol, `parse_url` tanpa scheme/host, ≤2048 karakter. Path `/admin` ditolak untuk non-admin; `/penerbit` ditolak untuk buyer.

---

## 6. Route aktual

| Method | URI | Name | Middleware | Handler | Status |
|---|---|---|---|---|---|
| GET | `/masuk` | `login` | `web,guest` | `AuthDemoController@login` | Existing (ditambah `guest`) |
| POST | `/masuk` | `login.store` | `web,guest,throttle:login` | `Auth\LoginController@store` | **New** |
| POST | `/keluar` | `logout` | `web,auth` | `Auth\LoginController@destroy` | **New** |
| GET | `/admin/masuk` | `admin.login` | `web,guest` | `AdminController@login` | Existing (ditambah `guest`) |
| GET | `/penerbit/masuk` | `publisher.login` | `web` | `PublisherController@loginAlias` (302) | Existing |

Tidak ada route POST kedua; form admin memakai `login.store` yang sama.

---

## 7. Batas B6

B6 menyediakan mekanisme kredensial + sesi + logout + throttle + error + redirect aman. B6 **tidak** menyelesaikan registrasi, lupa/reset password, verifikasi email, onboarding, proteksi route portal, policy ownership, atau seeding akun development (B8).