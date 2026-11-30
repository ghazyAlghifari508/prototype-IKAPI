# IKAPI Onboarding Checklist

Centang sendiri setelah setiap langkah benar-benar berhasil. Jangan menyalin checklist yang sudah tercentang.

## Before setup

- [ ] Git tersedia (`git --version`).
- [ ] PHP 8.4+ tersedia (`php -v`).
- [ ] Ekstensi PHP wajib aktif, termasuk `pdo_mysql` (`php -m`).
- [ ] Composer 2 tersedia (`composer --version`).
- [ ] Node.js 20/22 LTS tersedia (`node --version`).
- [ ] npm tersedia (`npm --version` atau `npm.cmd --version`).
- [ ] MySQL 8 server berjalan dan bisa diakses.
- [ ] Repository sudah di-clone (atau existing clone aman).
- [ ] Branch PIC / foundation yang disetujui sudah tersedia.

## Project initialization

- [ ] Environment checker dijalankan: `.\scripts\check-environment.ps1` (dengan path eksplisit jika perlu).
- [ ] PHP dependencies terpasang: `composer install`.
- [ ] Frontend dependencies terpasang: `npm ci`.
- [ ] `.env` tersedia (tidak menimpa file lama).
- [ ] `APP_KEY` terinisialisasi (tidak mengganti key valid lama).
- [ ] Database `ikapi_marketplace` tersedia.
- [ ] `php artisan migrate:status` berhasil terhubung.
- [ ] Migrasi diterapkan: `php artisan migrate` (tanpa reset).
- [ ] `DEVELOPMENT_SEED_PASSWORD` + `DEVELOPMENT_SEED_ALLOWED_DATABASES` diisi jika butuh akun.
- [ ] Development seeding dijalankan eksplisit (`-WithDevelopmentData` atau `db:seed --class=DevelopmentSeeder`).
- [ ] Frontend assets siap: `npm run build`.

## Start development

- [ ] Laravel berjalan: `php artisan serve`.
- [ ] Vite berjalan (jika perlu): `npm run dev`.
- [ ] Login berhasil dengan akun development sesuai role.
- [ ] Skenario development diketahui (`docs/backend/development-data/05-scenario-catalog.md`).
- [ ] Database testing terpisah (`ikapi_marketplace_test`) dan tidak berisi data penting.
- [ ] Branch saat ini benar (`git branch --show-current`).
- [ ] Scope UC/PIC sudah dibaca.
- [ ] Shared file ownership dipahami (`docs/backend/frontend-integration/10-shared-file-conflict-mitigation.md`).
- [ ] PIC-specific agent instructions tersedia setelah B11 (jika sudah dirilis).

## If something fails

- [ ] Jalankan checker dengan `-Diagnostic` dan salin ringkasannya (tanpa `.env`/password/APP_KEY).
- [ ] Baca `09-troubleshooting.md` sesuai kategori error.
- [ ] Jangan menjalankan `migrate:fresh`, `db:wipe`, atau menghapus database sebagai langkah pertama.
- [ ] Laporkan ke coordinator dengan diagnostic + exact error (redacted).
