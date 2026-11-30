# B1 / 14 — Development Environment & Team Readiness

Fase: **B1 (audit-only)**. Tidak ada dependency dipasang, tidak ada `composer setup` dijalankan, tidak ada migration dijalankan.

---

## 1. Requirement runtime vs terpasang

| Kebutuhan | Sumber requirement | Kondisi mesin audit | Status |
|---|---|---|---|
| PHP **8.4** | `composer.json` (`"php": "^8.4"`), README, CI (`php-version: '8.4'`) | 8.4.27 (Laragon, ZTS VS17) | OK |
| Ekstensi `pdo_mysql, intl, mbstring, zip, gd` | README “Prasyarat”, CI `extensions:` | Semua ada (+ `sqlite3`, `curl`, `openssl`) | OK |
| Composer 2 | README, CI | Ada (shim di `C:\ProgramData\ComposerSetup\bin`, `C:\laragon\bin\composer`), versi tidak terbaca dari shell karena `php` tidak di `PATH` | **UNVERIFIED** |
| Node.js **24** | README “Node.js 24”, CI `node-version: '24'` | **v22.23.4** | **MISMATCH** |
| npm | README `npm install`; CI `npm ci` | Ada di `C:\laragon\bin\nodejs\node-v22\`, tidak di `PATH`; `node_modules` (55 entri) & `public/build/manifest.json` sudah ada | Terpasang, versi **UNVERIFIED** |
| MySQL 8 | README, CI `mysql:8.4` | 8.4.3 (Laragon) | OK |
| DB `ikapi_marketplace` & `ikapi_marketplace_test` | README “Database kosong …” | Keduanya ada, 9 tabel, 3 migration sudah dijalankan | OK |
| Git | — | Ada; `origin` tanpa kredensial di URL | OK |

Detail versi & bukti ada di `01-repository-baseline.md` §5.

---

## 2. Script development yang tersedia (dan efek sampingnya)

Sumber: `composer.json` `"scripts"`, `package.json` `"scripts"`.

| Script | Isi | Efek samping |
|---|---|---|
| `composer setup` | `composer install` → copy `.env` bila belum ada → `key:generate` only when `APP_KEY` is empty → **`migrate --seed`** → `npm install` → `npm run build` | **Menulis DB** (migration + seeder) dan membuat `public/build`. Aman untuk lokal kosong, **jangan** dijalankan di environment dengan data |
| `composer dev` | `artisan dev` (perintah `dev` tersedia: “Run the dev processes”) | Menjalankan proses dev (server + vite); tidak saya jalankan |
| `composer lint` / `lint:check` | `pint --parallel` / `--test` | Format / cek format; `pint.json` ada |
| `composer types:check` | `phpstan analyse` | `phpstan.neon` + `larastan/larastan` |
| `composer test` | `config:clear` → `lint:check` → `types:check` → `php artisan test` | Mengosongkan config cache; menjalankan test ke DB `ikapi_marketplace_test` |
| `composer ci:check` | `@test` | Sama seperti di atas |
| `npm run dev` / `build` | `vite` / `vite build` | Menulis `public/build` (untracked) |

Catatan penting: `composer setup` **menjalankan migration + seeder**. Di kondisi sekarang seeder kosong, jadi efeknya hanya membuat 9 tabel skeleton. Setelah B8 mendarat, script yang sama akan menyemai akun/record development — dokumentasi B10 harus memperbarui makna script ini.

---

## 3. Kesiapan langkah onboarding 8 PIC

Target alur (dari prompt B1 §18): clone → dependency → MySQL lokal → migrate → seed → login akun development → jalankan aplikasi → mulai develop.

| # | Langkah | Kondisi aktual | Status |
|---|---|---|---|
| 1 | Clone / update repo | 8 branch PIC tersedia di remote pada commit yang sama (`3768905`) | ✅ tersedia |
| 2 | Dependency | `composer install` & `npm install` belum diverifikasi jalan di mesin ini (Node 22 vs syarat 24); `vendor/` dan `node_modules/` sudah ada | ⚠️ berisiko (versi Node) |
| 3 | Konfigurasi MySQL | `.env` sudah ada & terisi; DB `ikapi_marketplace` ada | ✅ (lokal mesin audit) |
| 4 | Jalankan migration | 3 migration sudah dijalankan, 9 tabel (lihat doc 06 §3) | ✅ |
| 5 | Jalankan seeder | `DatabaseSeeder` **kosong** — nol record | ❌ belum ada data |
| 6 | Login akun development | **Tidak ada akun DB.** Autentikasi belum ada; yang ada akun demo browser: `pembeli@demo.ikapi.id`, `penerbit@demo.ikapi.id`, `pending@demo.ikapi.id`, password `demo12345` (`resources/js/ikapi/p6/auth/login.js:15-20`) | ❌ (B6/B8) |
| 7 | Jalankan aplikasi | `php artisan serve` → `/` 200, `/katalog` 200, `/masuk` 200, `/admin/masuk` 200 (diverifikasi saat audit) | ✅ |
| 8 | Mulai develop | Tidak ada panduan kontribusi, tidak ada `AGENTS.md`/`CLAUDE.md`, tidak ada aturan ownership domain | ❌ (B11) |

Kesimpulan: PIC bisa **melihat** aplikasi hari ini, tetapi belum bisa **login** atau **menyimpan data**. Fondasi B4–B8 wajib selesai sebelum alur 5–6 terpenuhi.

---

## 4. Akurasi dokumentasi setup

| Dokumen | Klaim | Kenyataan | Dampak |
|---|---|---|---|
| `README.md` | “Tahap saat ini masih frontend-only: seluruh halaman prototype HTML … belum dikonversi ke Blade” | 78 view Blade sudah ada (P05–P11 selesai) | Menyesatkan PIC baru |
| `README.md` | Struktur menyebut `resources/views/welcome.blade.php` | File tidak ada | Perintah/rujukan mati |
| `README.md` | Stack “Alpine.js + Axios” | Axios tidak ada di `package.json`; Alpine terpasang tapi tidak di-bootstrap (`resources/js/app.js:12-18`) | Ekspektasi salah |
| `README.md` | “Migrasi database belum diperlukan untuk tahap ini” | Benar untuk runtime `file`/`sync`, tetapi DB sudah ada & migration sudah jalan; setelah B4–B8 kalimat ini harus dihapus | Kadaluwarsa |
| `docs/HANDOFF_SESSION.md` | Stack HTML+CDN, branch `prototype-only`, jumlah file 63 | Stack Blade+Vite, branch kerja lain, 40 HTML | Kadaluwarsa |
| `.env.example` | 3 key mail tambahan (`MAIL_PASSWORD_RESET_MAILER`, `MAIL_PUBLISHER_APPROVAL_MAILER`, `MAIL_ACCOUNT_STATUS_MAILER`) | Tidak ada class `App\Mail`/`App\Notifications`; fitur email tidak ada | Sisa stack lama |

Tidak ada panduan setup yang menyebut: cara memakai path PHP absolut di Windows, cara menyalakan MySQL Laragon, atau cara membuat database kosong. B10 bertanggung jawab.

---

## 5. CI dan quality gate

| Aspek | Kondisi | Bukti |
|---|---|---|
| Trigger | `push` ke `main`; **semua** `pull_request` | `.github/workflows/tests.yml` |
| Database CI | service `mysql:8.4`, DB `ikapi_marketplace_test`, password khusus CI | idem |
| Langkah | checkout → PHP 8.4 + ext → Node 24 → `composer install` → copy `.env` → `key:generate` → **`migrate --force`** → `composer lint:check` → `npm ci` → `npm run build` → `php artisan test` | idem |
| Quality tool | Pint (`pint.json`), Larastan (`phpstan.neon`), Pest | `composer.json`, file config |
| Test yang ada | `tests/Feature/ExampleTest.php` (GET `/` → 200), `tests/Unit/ExampleTest.php` (`true === true`) | `tests/` |
| Test DB traits | `tests/Pest.php` sengaja **tidak** memasang `RefreshDatabase` (“current stage is a database-free frontend foundation”) | `tests/Pest.php:20-24` |

Risiko: 50 route terdaftar hanya diuji oleh 1 feature test. Setelah fondasi backend mendarat, gate ini tidak akan menangkap regresi route/migration. B12 (Testing & Integration Readiness) harus menutup celah ini; B1 hanya mencatat.

---

## 6. Model environment tim

```mermaid
flowchart TD
  GH["Shared GitHub repo<br/>ghazyAlghifari508/prototype-IKAPI"] --> FB["feature/backend-foundation<br/>(B1-B12: migrations, models, auth, seeders, docs)"]
  FB -->|"distribusi commit / merge"| MEM["8 branch PIC<br/>fadli, ghazy, falih, dimas, devina, lydia, vayola, april"]
  MEM --> L1["Lokal PIC: app + DB sendiri<br/>ikapi_marketplace"]
  MEM --> L2["Lokal PIC: app + DB sendiri<br/>ikapi_marketplace"]
  L1 --> MIG["migration & model yang SAMA"]
  L2 --> MIG
```

Ketentuan yang sudah terlihat dari repository:

- Semua PIC menggunakan migration, model, dan fixture yang sama — tetapi **tidak** berbagi instance DB (tidak ada konfigurasi remote DB di repo; `.env.example` menunjuk `127.0.0.1`).
- Tidak ada Docker (sesuai constraint), tidak ada `docker-compose.yml`, tidak ada Sail yang dipakai (Sail hanya devDependency).
- Build asset bergantung pada Node 24 → harus diselaraskan (README + `.nvmrc`/`.node-version` tidak ada di repo).

---

## 7. Gap kesiapan environment (ringkas)

| Gap | Bukti | Blokir siapa | Fase penanganan |
|---|---|---|---|
| Belum ada akun development & seeder | `DatabaseSeeder.php` kosong | Semua PIC (login) | B6 (auth) + B8 (seeder) |
| Node 24 vs 22 di mesin lokal | `node -v` = v22.23.4; CI/README minta 24 | PIC yang build asset | B10 (dokumentasi + `.nvmrc`) |
| `php`/`npm` tidak di `PATH` (mesin audit) | `php`/`npm` “command not found” | PIC non-dev | B10 |
| Tidak ada panduan kontribusi/agent | tidak ada `AGENTS.md`/`CLAUDE.md`; `.gitignore` meng-ignore keduanya | Coding agent & PIC baru | B11 |
| README kadaluwarsa | lihat §4 | Semua PIC | B10 |
| `composer setup` belum aman untuk data | menjalankan `migrate --seed` | PIC yang menjalankannya di DB berisi | B10 |
| Tidak ada `.env.testing` / konvensi DB test | `phpunit.xml` force mysql `ikapi_marketplace_test` | PIC yang menulis test | B12 |

Tidak ada gap environment yang **memblokir B2** (desain database hanya butuh requirement, bukan runtime akun).