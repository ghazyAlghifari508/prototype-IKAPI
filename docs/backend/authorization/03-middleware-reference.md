# B7 / 03 — Middleware Reference

Registrasi alias: `bootstrap/app.php`.

---

## 1. `active` — `App\Http\Middleware\EnsureAccountIsActive`

| Item | Nilai |
|---|---|
| File | `app/Http/Middleware/EnsureAccountIsActive.php` |
| Alias | `active` |
| Parameter | — |
| Precondition | dijalankan setelah `auth` |
| Perilaku lolos | `user->status === AccountStatus::Active` |
| Perilaku tolak | logout guard web → `session()->invalidate()` → `regenerateToken()` → redirect `login` + error; JSON → 403 |
| Route | `/akun/profil`, `/akun/pengaturan`, `/keranjang`, `/akun/pesanan`, `/akun/perpustakaan`, `/akun/perpustakaan/{book}/baca`, `/akun/ulasan` |
| Test | `AccountEligibilityTest` (termasuk deaktivasi setelah login, token berubah, logout tetap jalan) |

Tanpa `auth`, middleware meneruskan request (auth yang menangani guest). Unknown status tidak pernah dianggap active (perbandingan enum ketat).

---

## 2. `role` — `App\Http\Middleware\EnsureUserHasRole`

| Item | Nilai |
|---|---|
| File | `app/Http/Middleware/EnsureUserHasRole.php` |
| Alias | `role` |
| Parameter | satu atau lebih nilai `UserRole` (`role:publisher`, `role:admin`) |
| Precondition | `auth` |
| Perilaku lolos | `UserRole::tryFrom($parameter) === $user->role` untuk salah satu parameter |
| Perilaku tolak | tanpa user, parameter tidak valid, atau tidak ada kecocokan → **403** |
| Route | `/penerbit/*` (`role:publisher`), `/admin/*` (`role:admin`) |
| Test | `RoleAccessTest`, `RouteProtectionTest` (parameter invalid/tanpa parameter) |

Tidak ada fallback untuk role unknown; tidak ada multi-role.

---

## 3. `publisher.approved` — `App\Http\Middleware\EnsurePublisherIsApproved`

| Item | Nilai |
|---|---|
| File | `app/Http/Middleware/EnsurePublisherIsApproved.php` |
| Alias | `publisher.approved` |
| Parameter | — |
| Precondition | `auth` + `role:publisher` |
| Perilaku lolos | profile penerbit ada dan `PublisherStatus::Approved` |
| Perilaku tolak | role bukan publisher / profile tidak ada → **403**; pending/rejected → redirect `publisher.status` (302) |
| Route | 7 route portal penerbit (dashboard, buku, pesanan, keuangan, ulasan, pengaturan, invoice) |
| Test | `PublisherEligibilityTest` (approved/pending/rejected/missing profile, tanpa loop) |

Status page tidak memakai middleware ini.

---

## 4. Kombinasi route

| Grup | Middleware |
|---|---|
| `/akun/*`, `/keranjang`, library/reader/ulasan | `web, auth, active` |
| Bantuan/chatbot, onboarding, status penerbit | `web, auth` |
| `/penerbit/*` (operasi) | `web, auth, role:publisher, publisher.approved` |
| `/admin/*` (operasi) | `web, auth, role:admin` |
| Login/daftar/lupa sandi/admin login/alias penerbit | `web, guest` |
| Logout | `web, auth` |
| Publik | `web` |

Urutan `auth` selalu sebelum middleware eligibility/role.

---

## 5. Perilaku respons

| Kondisi | Respons |
|---|---|
| Guest ke route auth | redirect `route('login')` |
| Authenticated tanpa role | 403 (bukan redirect login) |
| Akun inactive | logout + redirect login + error |
| Publisher pending/rejected | 302 ke status page |
| Publisher tanpa profile | 403 |
| JSON tanpa auth | 401 (framework) |
| JSON tanpa role | 403 bervalidasi |

Tidak ada redirect ke halaman yang membutuhkan permission yang sama (anti-loop).