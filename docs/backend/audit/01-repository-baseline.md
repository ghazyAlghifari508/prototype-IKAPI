# B1 / 01 — Repository Baseline

Fase: **B1 (audit-only)**. Dokumen ini tidak mengubah satu baris pun application code.
Branch kerja B1: `feature/backend-foundation` (dibuat dari `3768905` atas instruksi pemilik; belum di-push, belum ada commit).
Semua temuan di bawah berasal dari pemeriksaan langsung repository pada commit `376890546999d08441f2b2c1c9b6adb278bfaa5f` (2026-11-29 14:43:04 +0700).

---

## 1. Required repository baseline table

| Item | Actual value | Evidence | Status |
|---|---|---|---|
| Laravel version | **13.42.0** (`laravel/framework` `v13.42.0` di lockfile) | `php artisan --version` → `Laravel Framework 13.42.0`; `composer.lock` → `"name": "laravel/framework", "version": "v13.42.0"` | Verified |
| PHP requirement | `^8.4` | `composer.json` → `"require": { "php": "^8.4" }` | Verified |
| Database driver | **mysql** untuk runtime & testing; default framework di config adalah `sqlite` | `.env`/`.env.example` → `DB_CONNECTION=mysql`; `config/database.php:20` → `env('DB_CONNECTION', 'sqlite')`; `phpunit.xml` → `DB_CONNECTION=mysql` + `DB_DATABASE=ikapi_marketplace_test` (force) | Verified |
| Authentication | **Tidak ada autentikasi nyata.** Tidak ada `Auth::`, tidak ada guard/middleware terpasang, tidak ada Breeze/Fortify/Jetstream di manifest. Login/register adalah halaman demo (`AuthDemoController`) yang memvalidasi di browser dan menulis `localStorage` | `app/Http/Controllers/AuthDemoController.php:8-16` (docblock “No Laravel Auth, no password hashing…”); `bootstrap/app.php` → `withMiddleware(function (Middleware $middleware) { // })` kosong; `composer.json` require hanya `laravel/framework`, `laravel/tinker`, `php` | Verified |
| Payment integration | **Tidak ada.** Tidak ada dependency Midtrans, tidak ada entri di `config/services.php`; yang ada adalah simulasi Snap buatan sendiri di browser | `composer.json` (tidak ada midtrans); `grep -i midtrans config/services.php` → kosong; `resources/js/ikapi/p6/checkout/cart.js` (`setDemoPaymentStatus()`, `triggerDirectPaymentModal()`, `selectPaymentMethod()`); `resources/views/buyer/checkout/cart.blade.php:274-338` (7 tombol metode) | Verified |
| Frontend architecture | **Blade 78 view + Tailwind CSS 4 + Vite 6 + JavaScript vanilla (54 modul) + Alpine 3 terpasang tetapi tidak dipakai.** Tanpa React/Inertia/Vue/Livewire | `find resources/views -name '*.blade.php'` → 78; `resources/js/app.js:1-13` komentar “Alpine is installed but intentionally not bootstrapped”; `package.json` devDependencies; `vite.config.js:6-15` | Verified |

Catatan pemisahan **requirement runtime** vs **runtime terpasang** ada di §5.

---

## 2. Branch, commit, dan working tree

| Item | Nilai | Bukti |
|---|---|---|
| Branch aktif saat audit dimulai | `ghazy` | `git branch --show-current` |
| Branch kerja B1 (setelah keputusan pemilik) | `feature/backend-foundation`, dibuat dari `3768905` | `git switch -c feature/backend-foundation` |
| Current commit | `376890546999d08441f2b2c1c9b6adb278bfaa5f` | `git rev-parse HEAD` |
| Working tree | Kotor **sebelum** B1: ` M docs/prompts/p1.md` (+1641 / −46 baris) — perubahan pemilik, bukan hasil B1 | `git status --short`; `git diff --stat docs/prompts/p1.md` |
| File yang saya buat | Hanya `docs/backend/audit/*.md` | lihat `B1-HANDOFF.md` §J |
| Branch `develop` | **Tidak ada** | `git branch -a \| grep -i develop` → kosong |
| Remote | `origin` = `https://github.com/ghazyAlghifari508/prototype-IKAPI.git` (tanpa kredensial di URL) | `git remote -v` |

Branch yang ada (semua menunjuk commit `3768905`):

```text
lokal : main, prototype-only, april, devina, dimas, falih, fadli, ghazy, lydia, vayola,
        feature/backend-foundation (baru, dari origin/main)
remote: origin/main, origin/prototype-only, origin/{april,devina,dimas,falih,fadli,ghazy,lydia,vayola}
```

Riwayat 5 commit terakhir (`git log -5 --oneline`):

```text
3768905 chore: remove stray .orig_probe.zip export archive
96f23c4 Keranjang: hapus tombol favorit pada baris item
d9dd696 Perbaiki drawer admin dan buka akses login/register demo
1e2079d Migrasi prototype IKAPI Jabar ke Laravel 13 + Blade + Tailwind 4 (P01-P11)
f243012 chore: remove Laravel Breeze scaffold completely
```

Implikasi untuk backend foundation: `main`, seluruh branch PIC, dan branch B1 berada pada **commit identik** — belum ada divergensi, sehingga migrasi/seed/model yang dibuat B4–B8 tidak akan konflik dengan pekerjaan lama.

---

## 3. Repository rules dan konfigurasi repositori

| Aspek | Nilai | Bukti |
|---|---|---|
| Code owner | Semua file: `@ghazyAlghifari508` | `.github/CODEOWNERS` |
| CI | Workflow `Tests`, trigger `push` ke `main` dan **semua** `pull_request`; MySQL 8.4 service; PHP 8.4 + ext `pdo_mysql,intl,mbstring,zip,gd`; langkah: `composer install` → `cp .env.example .env` → `key:generate` → `migrate --force` → `composer lint:check` → `npm ci` → `npm run build` → `php artisan test` | `.github/workflows/tests.yml` |
| Dependabot | Hanya ecosystem `github-actions`, mingguan, cooldown 5 hari | `.github/dependabot.yml` |
| Ignore | `.env`, `/vendor`, `/node_modules`, `/public/build`; **juga** file instruksi agent (`/AGENTS.md`, `/CLAUDE.md`, `/.cursor`, `/.agents`, `/.claude`, `/.codex`, …) | `.gitignore` |
| File instruksi agent | **Tidak ada** `AGENTS.md`/`CLAUDE.md`/`.cursorrules` di repo (dan memang di-ignore) | `find . -maxdepth 3 -iname 'AGENTS.md' -o -iname 'CLAUDE.md' …` → kosong |

Bidak CI `migrate --force` berarti begitu B4 mendarat, pipeline otomatis memvalidasi migration di MySQL 8.4 — checkpoint pertama untuk database foundation.

---

## 4. Inventaris source dan dokumentasi (HEAD, tracked)

| Area | Jumlah file | Catatan |
|---|---|---|
| `app/Http/Controllers` | 6 | `AdminController` (75), `AuthDemoController` (50), `BuyerPagesController` (104), `CommunityController` (162), `PublisherController` (81), `Controller` (8) |
| `app/Models` | 1 | `User.php` (49 baris, model skeleton) |
| `app/Support` | 2 | `Fixtures.php` (169), `Navigation.php` (127) |
| `resources/views` | 78 | Blade; 6 layout (`public`, `auth`, `plain`, `portal`, `publisher`, `admin`) + `components/ikapi` + `partials/*` |
| `resources/js` | 54 | 1 entry `app.js` + `ikapi/{demo,shell,modal,toast,shared,shared.buyer}` + modul `p5`–`p9` |
| `resources/data/ikapi` | 17 | Fixture JSON (books, home, catalog, agenda, community-seed, orders, publisher, admin, …) |
| `routes` | 2 | `web.php` (160 baris), `console.php` (8) |
| `database` | 6 | 3 migration, 1 factory, 1 seeder, + `.gitkeep` |
| `config` | 10 | config Laravel standar |
| `tests` | 4 | `Pest.php`, `TestCase.php`, `Feature/ExampleTest.php`, `Unit/ExampleTest.php` (+ `Unit/.gitkeep`) |
| `docs` | 2736 | mayoritas `docs/migration/*.json` dan `docs/design/**` |
| **Total tracked** | **3039** | `git ls-files \| wc -l` |

Route terdaftar: **50** (`php artisan route:list --except-vendor --json | jq length`), termasuk 6 route proof-of-pipeline `ui/*` + `ui/foundation` yang bukan halaman produk (`routes/web.php:141-160`).

Dokumentasi yang tersedia:

| Lokasi | Isi | Jumlah |
|---|---|---|
| `docs/migration/` | Laporan per fase P01–P11 (`.md`) + artefak `.json` | 43 file (13 `.md`) |
| `docs/prompts/` | Prompt fase P01 + B-series (`p1.md`..`p12.md`) | 12 file, 3745 baris |
| `docs/spec/` | `SCENARIO USE CASE_TERBARU.docx`, `USE CASE.drawio`, `ERD.drawio`, `SKEMA RELASI.drawio`, `BPMN AS IS.drawio`, `bpmn_tobe_fixed2.drawio.png`, Proposal PDF | 7 file |
| `docs/design/` | `prototype-copy/` (sumber HTML), `assets/`, `page-ref/`, `scrape-ref/` | 40 HTML di `prototype-copy` (22 user, 9 penerbit, 9 admin) + 1 `chatbot-widget.js` |
| `docs/HANDOFF_SESSION.md` | Ringkasan desain/prototype | 155 baris |
| `README.md` | Instruksi setup | 1491 byte |

---

## 5. Runtime requirement vs runtime terpasang (environment findings)

| Kebutuhan | Diminta oleh | Terpasang di mesin ini | Status |
|---|---|---|---|
| PHP 8.4 | `composer.json`, README, CI | **8.4.27** (ZTS VS17 x64), `C:\laragon\bin\php\php-8.4.27-Win32-vs17-x64\php.exe` | OK |
| Extensi PHP `pdo_mysql, intl, mbstring, zip, gd` | README, CI | `pdo_mysql`, `intl`, `mbstring`, `zip`, `gd`, `sqlite3`, `curl`, `openssl` semua **ada** (`php -m`) | OK |
| Composer 2 | README, CI (`tools: composer:v2`) | Shims ada di `C:\ProgramData\ComposerSetup\bin` dan `C:\laragon\bin\composer`; versi tidak dapat dibaca karena `php` tidak ada di `PATH` shell | Terpasang, versi **UNVERIFIED** |
| Node.js **24** | README, CI (`node-version: '24'`) | **v22.23.4** (`C:\laragon\bin\nodejs\node-v22\node.exe`) | **MISMATCH** — mesin lokal di bawah syarat README/CI |
| npm | README (`npm install`) | Ada di `C:\laragon\bin\nodejs\node-v22\` tapi tidak di `PATH`; `node_modules` sudah ada (55 entri) dan `public/build/manifest.json` sudah ada | Terpasang, versi **UNVERIFIED** |
| MySQL 8 | README, CI (`mysql:8.4`) | Server **8.4.3** (Laragon) — saya start lokal untuk audit dan sudah saya hentikan | OK |
| Database `ikapi_marketplace` + `ikapi_marketplace_test` | README | Keduanya ada; masing-masing 9 tabel (lihat `06-database-foundation-audit.md`) | OK |

Catatan environment yang relevan untuk onboarding PIC:

- `php`, `composer`, `node`, `npm` **tidak ada di `PATH`** shell ini; semua command harus memakai path absolut (mis. `C:\laragon\bin\php\php-8.4.27-Win32-vs17-x64\php.exe artisan serve`).
- `.env` sudah ada dan terisi (`APP_KEY` terisi, `DB_DATABASE=ikapi_marketplace`), sehingga aplikasi jalan tanpa setup ulang.
- `package.json` punya `playwright` sebagai devDependency, tetapi tidak ada test frontend di `tests/` (hanya `Unit`/`Feature` PHP). Artefak Playwright dari fase prototype tidak ikut ke repository ini.

---

## 6. Command yang dijalankan (read-only) dan hasilnya

```text
git branch --show-current                 -> ghazy
git rev-parse HEAD                        -> 376890546999d08441f2b2c1c9b6adb278bfaa5f
git status --short                        -> " M docs/prompts/p1.md"
git log -5 --oneline                      -> (lihat §2)
git remote -v                             -> origin https://github.com/ghazyAlghifari508/prototype-IKAPI.git
git branch -a / ls-remote                 -> 10 branch lokal + 10 remote (lihat §2)
php artisan --version                     -> Laravel Framework 13.42.0
php artisan route:list --except-vendor    -> 50 route
mysql -u root -e "..." (information_schema) -> 9 tabel di ikapi_marketplace & ikapi_marketplace_test
php -v ; php -m                           -> PHP 8.4.27 ; ext lihat §5
node -v                                   -> v22.23.4
find resources/views -name '*.blade.php'  -> 78
find docs/design/prototype-copy -name '*.html' -> 40
```

Tidak ada command yang gagal, **kecuali**: `composer --version`, `npm -v`, dan pemanggilan `php` tanpa path absolut (semuanya gagal karena `PATH`, lihat §5). Perbedaan versi Node tidak divalidasi ulang dengan `npm ci`/`npm run build` karena B1 bersifat audit.

---

## 7. Inkonsistensi dokumen lama vs repository (temuan awal)

| Dokumen | Klaim | Kondisi repository | Jenis |
|---|---|---|---|
| `README.md` | “seluruh halaman prototype HTML … belum dikonversi ke Blade, dan belum ada fitur bisnis yang memakai database” | 78 view Blade hasil P05–P11 sudah ada; aplikasi sudah berupa Blade penuh | Kadaluwarsa (stale) |
| `README.md` (Struktur) | `resources/views/welcome.blade.php` | File tidak ada (tidak pernah ada setelah migrasi) | Kadaluwarsa |
| `README.md` (Stack) | “Alpine.js + Axios” | Axios tidak ada di `package.json`; Alpine terpasang tetapi tidak dipakai | Kadaluwarsa |
| `docs/HANDOFF_SESSION.md` §1 | Branch aktif `prototype-only`; stack “HTML5, Tailwind via CDN, Vanilla JavaScript” | Branch aktif sekarang `feature/backend-foundation`; stack aplikasi Blade + Vite (Tailwind via build) | Kadaluwarsa |
| `docs/HANDOFF_SESSION.md` §2 | `prototype-copy`: user 32 file, penerbit 17, admin 14 (total 63) | Aktual: **22 / 9 / 9 = 40** HTML | Angka tidak akurat |
| `docs/migration/p1-architecture-blueprint.md` | “inventaris 45 file, coverage 100%” | Aktual 40 HTML + 1 JS = 41 file di `prototype-copy` | Angka tidak akurat |

Perbedaan ini dicatat, tidak diperbaiki (B1 §3.1/§3.2: dokumen lama bukan source of truth; perbaikan dokumen lama bukan wewenang B1).

---

## 8. Keterbatasan pemeriksaan

- Semua verifikasi bersifat statis + satu pemeriksaan runtime database lokal; **tidak ada** browser QA, build, atau test suite yang dijalankan (B1 §23).
- Schema database di lingkungan lain (mis. deployment) tidak diperiksa; hanya MySQL lokal.
- Versi Composer/npm tidak dapat dibaca pada environment ini → ditandai UNVERIFIED, bukan diasumsikan.
- File `docs/prompts/p1.md` yang termodifikasi lokal tidak saya sentuh; isinya yang saya baca adalah versi working tree (prompt B1), bukan versi di HEAD.
