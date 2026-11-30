# IKAPI Jawa Barat — E-Book Store

Marketplace dan katalog e-book untuk penerbit anggota IKAPI Jawa Barat.

Repository ini sudah memakai **Laravel 13 + Blade + Tailwind CSS 4 + Vite 6 + MySQL**. Migrasi HTML prototype ke Blade (P1–P11) selesai; shared backend foundation B1–B9 tersedia. Feature bisnis per PIC masih dikerjakan pada branch masing-masing.

## Technology Stack

| Layer | Teknologi |
|---|---|
| Backend | PHP 8.4, Laravel 13 |
| Frontend | Blade, Tailwind CSS 4, Vite 6, vanilla JS (Alpine terpasang, tidak dipakai) |
| Database | MySQL 8 (schema via migrations) |
| Auth | Laravel session auth (B6) + policy/middleware (B7) |
| Testing | Pest/PHPUnit, MySQL test database terpisah |

## Current Development Status

- Frontend prototype sudah menjadi Blade dan tetap menjadi acuan visual.
- Shared backend foundation tersedia: migration, model/enum, auth, authorization, development data, route/controller/JS transition.
- Sebagian halaman masih memakai fixture/demo preview sampai PIC menyelesaikan integrasi domainnya.
- Belum semua fitur bisnis selesai; jangan menganggap aplikasi production-ready.

Detail status: `docs/backend/frontend-integration/` dan `docs/backend/development-data/`.

## Prerequisites

Wajib:

- **Git** 2.x
- **PHP 8.4+** dengan ekstensi `pdo`, `pdo_mysql`, `openssl`, `mbstring`, `ctype`, `fileinfo`, `tokenizer`, `xml`, `dom`, `filter`, `hash`, `iconv`, `json`, `libxml`, `session`, `pcre`
- **Composer 2.x**
- **Node.js 20+ (LTS 22 disarankan)** dan **npm** (repo memakai `package-lock.json`)
- **MySQL 8.x** (repository diuji pada MySQL 8.4.3; MariaDB belum disetujui sebagai pengganti)
- **Windows PowerShell 5.1+**

Opsional: phpMyAdmin/MySQL Workbench, VS Code, Laragon/XAMPP sebagai penyedia tool (bukan syarat).

Docker **tidak diperlukan**. Composer/npm/PHP/MySQL harus bisa dipanggil dari terminal; jika tidak ada di PATH, gunakan parameter path pada script (lihat bawah).

## Quick Start

Jalankan dari root repository (folder yang berisi `composer.json` dan `artisan`).

1. **Cek environment** (read-only, aman sebelum `vendor/` ada):

   ```powershell
   powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\check-environment.ps1
   ```

   Jika tool tidak ada di PATH, tambahkan path eksplisit:

   ```powershell
   powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\check-environment.ps1 `
     -PhpPath "C:\path\to\php.exe" -ComposerPath "C:\path\to\composer.phar" `
     -NodePath "C:\path\to\node.exe" -NpmPath "C:\path\to\npm.cmd"
   ```

2. **Buat database lokal** (sekali):

   ```sql
   CREATE DATABASE IF NOT EXISTS ikapi_marketplace
       CHARACTER SET utf8mb4
       COLLATE utf8mb4_unicode_ci;
   ```

3. **Setup lokal** (tidak menimpa `.env`, APP_KEY, atau data yang ada):

   ```powershell
   powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\setup-local.ps1
   ```

4. **Inisialisasi development data** (eksplisit; butuh password lokal di `.env`):

   Tambahkan ke `.env` (jangan commit):

   ```dotenv
   DEVELOPMENT_SEED_PASSWORD=<minimal 12 karakter, lokal saja>
   DEVELOPMENT_SEED_ALLOWED_DATABASES=ikapi_marketplace
   ```

   Lalu:

   ```powershell
   powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\setup-local.ps1 -WithDevelopmentData
   ```

5. **Jalankan aplikasi** (dua terminal):

   ```powershell
   php artisan serve
   ```

   ```powershell
   npm run dev
   ```

   Buka `http://127.0.0.1:8000`.

Panduan lengkap: `docs/backend/developer-setup/02-windows-local-setup.md` dan `03-manual-setup.md`.

## Database Setup

- Development: `ikapi_marketplace`
- Testing: `ikapi_marketplace_test` (disposable; `phpunit.xml` memaksa target ini)
- Migration normal: `php artisan migrate` (jangan `migrate:fresh` pada database development)
- Cek status: `php artisan migrate:status`
- Detail: `docs/backend/developer-setup/05-mysql-and-testing-database.md`

## Development Accounts

Akun sintetis disediakan oleh `DevelopmentSeeder` (bukan akun production). Contoh: `buyer.a@example.test`, `buyer.b@example.test`, `buyer.empty@example.test`, `admin@example.test`, `publisher.a@example.test`. Password berasal dari `DEVELOPMENT_SEED_PASSWORD` lokal.

Daftar lengkap, role/status, approval, dan skenario: `docs/backend/development-data/04-development-accounts.md` dan `05-scenario-catalog.md`.

## Running the Application

| Proses | Command | Wajib? |
|---|---|---|
| Laravel | `php artisan serve` | Ya, saat development |
| Vite dev server | `npm run dev` | Ya jika butuh live asset updates |
| Build aset | `npm run build` | Untuk menjalankan hasil build tanpa Vite dev |
| Queue worker | tidak perlu saat ini (`QUEUE_CONNECTION=sync`) | Tidak |
| Mail catcher/server | tidak perlu (`MAIL_MAILER=log`) | Tidak |

Catatan: `composer dev` pada repo ini memanggil `php artisan dev`, yang bukan command Laravel yang tersedia. Gunakan dua terminal di atas.

## Automated Testing

```powershell
php artisan test
```

- Test memakai `APP_ENV=testing` dan database `ikapi_marketplace_test` (dipaksa `phpunit.xml`, dijaga `tests/TestCase.php`).
- Jangan menyimpan data penting di database testing; test dapat me-reset schema database tersebut.
- MySQL tidak diganti SQLite hanya karena test DB belum siap.
- PHPStan: `vendor/bin/phpstan analyse --memory-limit=1G`
- Pint (scope perubahan): `vendor/bin/pint --test app config database routes tests/Feature/Transition`
  Catatan: `composer test` menjalankan Pint seluruh repo; sebagian file baseline B4 belum format Pint, jadi gunakan scope di atas.

## Team Branches

| PIC | Branch | Scope utama |
|---|---|---|
| Fadli | `fadli` | Authentication, buyer account |
| Ghazy | `ghazy` | Checkout, payment |
| Falih | `falih` | Cart, reviews, reader, bookmarks |
| Dimas | `dimas` | Publisher management, finance |
| Devina | `devina` | Invoice, library, admin identity |
| Lydia | `lydia` | Administrative management |
| Vayola | `vayola` | Catalog, book discovery |
| Aprila | `april` | Purchase history, listings |

Shared foundation dikembangkan di `feature/backend-foundation`. Distribusi ke branch PIC dilakukan setelah B12 dan persetujuan coordinator — lihat `docs/backend/developer-setup/08-git-onboarding-and-synchronization.md`.

## Documentation

| Kebutuhan | Dokumen |
|---|---|
| Setup Windows | `docs/backend/developer-setup/02-windows-local-setup.md` |
| Setup manual | `docs/backend/developer-setup/03-manual-setup.md` |
| Environment variables | `docs/backend/developer-setup/04-environment-configuration.md` |
| MySQL & test DB | `docs/backend/developer-setup/05-mysql-and-testing-database.md` |
| Development accounts/seeding | `docs/backend/developer-setup/06-development-accounts-and-seeding.md` |
| Run/test | `docs/backend/developer-setup/07-running-and-testing-the-application.md` |
| Git onboarding | `docs/backend/developer-setup/08-git-onboarding-and-synchronization.md` |
| Troubleshooting | `docs/backend/developer-setup/09-troubleshooting.md` |
| Checklist onboarding | `docs/backend/developer-setup/ONBOARDING-CHECKLIST.md` |
| Assignment & agent instructions | `docs/backend/assignments/README.md` |
| Runtime requirements | `docs/backend/developer-setup/01-runtime-requirements.md` |

Arsitektur backend: `docs/backend/architecture/`, database: `docs/backend/database/`, model: `docs/backend/models/`, auth: `docs/backend/authentication/`, authorization: `docs/backend/authorization/`.

## Troubleshooting

Ringkasan cepat:

- **`php`/`node`/`mysql` not recognized** → tambahkan ke PATH atau gunakan parameter `-PhpPath`/`-NodePath`/`-NpmPath` pada script.
- **Composer gagal** → pastikan PHP 8.4 dan `pdo_mysql` aktif; jalankan `composer --version`.
- **Database connection refused/unknown database** → jalankan MySQL dan buat `ikapi_marketplace`.
- **Vite manifest not found** → jalankan `npm run build` atau `npm run dev`.
- **Seeder ditolak** → periksa `DEVELOPMENT_SEED_PASSWORD`, `DEVELOPMENT_SEED_ALLOWED_DATABASES`, dan `APP_ENV=local`.
- **Login gagal** → gunakan akun sesuai role; akun inactive/pending publisher memang dibatasi.

Panduan lengkap: `docs/backend/developer-setup/09-troubleshooting.md`.
