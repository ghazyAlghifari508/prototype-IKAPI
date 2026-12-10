# Login dengan Google - panduan setup

Fitur sudah ada di kode (`Auth\GoogleAuthController`). Agar bisa dipakai, buat kredensial di Google lalu isi `.env`.

## 1. Buat OAuth client di Google Cloud Console

1. Buka <https://console.cloud.google.com/> lalu pilih/buat project.
2. **APIs & Services > OAuth consent screen**
   - User type: **External**, isi nama aplikasi, email dukungan, dan email developer.
   - Scopes: cukup `openid`, `email`, `profile` (default).
   - Selama status **Testing**, tambahkan email yang akan mencoba login di **Test users**. Email lain akan ditolak Google.
3. **APIs & Services > Credentials > Create credentials > OAuth client ID**
   - Application type: **Web application**.
   - **Authorized redirect URIs** (harus persis sama, tanpa garis miring di akhir). Daftarkan semua alamat yang dipakai untuk membuka situs:
     - `http://localhost:8000/masuk/google/callback`
     - `http://127.0.0.1:8000/masuk/google/callback`
     - alamat produksi, mis. `https://domain-anda.id/masuk/google/callback`
4. Salin **Client ID** dan **Client secret**.

## 2. Isi `.env` (jangan di-commit)

```
GOOGLE_CLIENT_ID=123456789012-xxxx.apps.googleusercontent.com
GOOGLE_CLIENT_SECRET=GOCSPX-xxxx
# Opsional: alamat callback tetap. Kosongkan agar mengikuti host yang sedang dibuka.
# GOOGLE_REDIRECT_URI=
```

Setelah mengubah `.env`, hentikan lalu jalankan ulang `composer run dev` (Ctrl+C sampai semua proses berhenti). Memuat ulang browser saja tidak cukup.

## 3. Periksa

```
php artisan google:check
```

Perintah ini memeriksa isi `.env`, mengirim kode percobaan ke Google untuk memastikan Client ID/Secret diterima (`invalid_grant` = benar, `invalid_client` = salah), dan menampilkan alamat callback yang harus terdaftar. Client secret tidak pernah dicetak.

## Perilaku di aplikasi

- Hanya untuk akun **pembeli**. Penerbit dan admin tetap memakai email dan kata sandi.
- Email Google baru: akun pembeli dibuat otomatis (email sudah terverifikasi oleh Google), email konfirmasi dikirim, lalu masuk ke onboarding.
- Akun Google yang sudah pernah masuk: langsung ke Perpustakaan.
- Email yang sudah terdaftar dengan kata sandi **tidak digabung otomatis** hanya karena Google. Pengguna diarahkan ke halaman `/masuk/google/hubungkan` dan harus memasukkan kata sandi akun tersebut (berlaku 10 menit, maksimal 5 percobaan per menit). Setelah benar, Google terhubung dan pengguna langsung masuk. Ini mencegah orang yang lebih dulu mendaftar dengan email korban mengambil alih akun saat korban memakai Google. Jika lupa kata sandi, gunakan "Lupa kata sandi" lalu ulangi.
- Akun nonaktif, bukan pembeli, atau email yang sudah terhubung ke akun Google lain ditolak dengan pesan yang jelas.
- Perlindungan: parameter `state` sekali pakai untuk CSRF, pertukaran kode dilakukan di server, email harus `email_verified`, dan endpoint dibatasi 20 permintaan per menit per IP.

## Pesan galat yang sering muncul di Google

| Pesan Google | Penyebab / solusi |
|---|---|
| `redirect_uri_mismatch` | Alamat callback belum terdaftar persis sama. Cek skema, host (`localhost` vs `127.0.0.1`), port. |
| `access_denied` / "app has not completed verification" | Consent screen masih Testing dan email belum ada di Test users. |
| `invalid_client` | Client ID/Secret salah atau salin kurang lengkap. Jalankan `php artisan google:check`. |
