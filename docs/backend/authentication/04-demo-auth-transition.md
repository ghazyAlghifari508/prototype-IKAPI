# B6 / 04 — Demo Auth Transition

B6 mengganti autentikasi hanya pada form login buyer/penerbit dan admin. Demo state lain dipertahankan sampai B9/PIC masing-masing.

---

## 1. Status form

| Form/halaman | Sebelum | Sesudah B6 |
|---|---|---|
| `auth-demo/login.blade.php` (buyer/penerbit) | JS menerima kredensial apa pun, menulis `ikapi_buyer_session_demo` | `POST /masuk` + `@csrf`; hasil ditentukan server; tidak menulis localStorage |
| `admin/login.blade.php` | JS menerima apa pun, menulis `ikapi_admin_session_demo` | `POST /masuk` dengan `portal=admin`; role admin dari DB; error server ditampilkan |
| `p6/auth/login.js` | fake login + skenario demo | presentasi saja (tab role, toggle password, link) |
| `p9/login.js` | fake login + preview session | presentasi saja (toggle password, tutup error) |
| Registrasi | demo JS | **tetap demo** (PIC Fadli) |
| Lupa/reset password | demo JS | **tetap demo** (PIC Fadli; broker siap) |
| Verifikasi email/onboarding | demo JS | **tetap demo** (PIC Fadli) |
| Status pengajuan penerbit | demo JS + localStorage | **tetap demo** (halaman tujuan redirect publisher non-approved) |

Elemen demo yang bertentangan dengan auth nyata dihapus dari dua form login: blok kredensial demo, chip skenario, panel pending (JS-only), catatan "belum terhubung backend", dan link pratinjau dashboard.

---

## 2. Matriks konsumen demo yang tersisa

| File/module | Dependensi demo saat ini | Pengganti auth nyata | Owner | Target | Risiko |
|---|---|---|---|---|---|
| `resources/js/ikapi/demo/state.js` | definisi/baca/tulis key `ikapi_*_session_demo` | Laravel session + `$request->user()` | B9 | B9 | Identitas browser dapat dipalsukan; tidak boleh dipercaya server |
| `resources/js/ikapi/demo/session.js` | guard portal & `safeNext` demo, key sesi | middleware/route B7 | B7/B9 | B7–B9 | Guard hanya UI |
| `resources/js/ikapi/buyer/detail.js` | `IkapiSession` untuk keputusan UI | data server / Blade | Falih | B9 | UI saja; jangan akses data sensitif |
| `resources/js/ikapi/p6/auth/register.js` | tulis pengajuan penerbit (`ikapi_publisher_application_demo`) | registrasi backend (C-02/C-03) | Fadli | PIC | Pengajuan tidak tersimpan server |
| `resources/js/ikapi/p6/auth/publisher-status.js` | baca status pengajuan demo | `publisher_profiles.status` via server | Fadli/Devina | PIC | Status tidak otoritatif |
| `resources/js/ikapi/p7/community-core.js` | baca sesi buyer demo untuk identitas | `$request->user()` | Falih/Lydia | B9 | Aksi komunitas belum tersimpan/terotorisasi |
| `resources/js/ikapi/p6/auth/forgot-password.js` | simulasi toast | broker + controller PIC | Fadli | PIC | Tidak ada email nyata |
| `resources/js/ikapi/p6/auth/verify-email.js` | simulasi | signed URL + notification PIC | Fadli | PIC | Verifikasi belum nyata |
| Header/nav buyer (`partials/public/header.blade.php`) | status login demo/statis | session-aware layout | B9 | B9 | Navigasi belum mencerminkan sesi nyata |
| Link "Keluar Akun" (`buyer/account/*`, library/orders/reviews) | anchor ke `route('login')` (GET) | form POST `logout` | B9 | B9 | Logout UI belum memanggil endpoint nyata |
| `AuthDemoController` | render halaman GET | tetap sebagai view-only | — | — | Tidak ada aksi auth |

---

## 3. Aturan keamanan mixed-mode

- Demo identity **tidak** memberi akses ke data server nyata; endpoint nyata hanya memakai session guard.
- Form login yang sudah nyata tidak boleh jatuh kembali ke demo saat backend gagal.
- Tidak ada bridging `localStorage → Auth::login`.
- `?role=`/`portal=` hanya kosmetik/konteks; identitas dari DB.
- Halaman demo tetap dapat dibuka pada preview lokal, tetapi B7 harus memastikan route dengan data sensitif terlindungi sebelum data nyata dipakai.

---

## 4. Kondisi pensiun demo (B9)

1. Layout/header membaca `$request->user()` (bukan localStorage).
2. Semua kontrol logout memakai `POST /keluar`.
3. Registrasi/pengajuan penerbit memakai endpoint nyata.
4. Komunitas memakai identitas server.
5. Setelah tidak ada consumer, `demo/state.js` dan `demo/session.js` dapat dihapus.
6. `docs/design/prototype-copy/` tidak boleh diubah.