# B4 / 01 — MySQL Environment

Fase **B4 (implementation)**. Semua angka di dokumen ini diverifikasi langsung pada mesin audit (2026-11-29).

---

## 1. Runtime aktual

| Component | Required | Actual | Verification | Status |
|---|---|---|---|---|
| PHP | `^8.4` (`composer.json`) | **8.4.27** (ZTS VS17 x64, Laragon) | `php -v` | Verified |
| PDO MySQL | wajib | `pdo_mysql` aktif | `php -m` | Verified |
| Laravel | existing | **13.42.0** | `artisan --version` | Verified |
| MySQL client | untuk inspeksi | 8.4.3 (Laragon) | `mysql --version` | Verified |
| MySQL server | MySQL 8.x, InnoDB, FK | **8.4.3 MySQL Community Server** (bukan MariaDB) | `SELECT VERSION()` | Verified |
| Charset/collation server | utf8mb4 | `utf8mb4` / `utf8mb4_unicode_ci` | `@@character_set_server` | Verified |
| Storage engine default | InnoDB | InnoDB | `@@default_storage_engine` | Verified |
| SQL mode | strict | `STRICT_TRANS_TABLES` aktif | `@@sql_mode` | Verified |
| Composer | 2 | tersedia (`C:\ProgramData\ComposerSetup`) | shim | Tersedia, versi tidak dibaca |
| Docker | **tidak dipakai** | tidak ada instalasi/konfigurasi | — | Sesuai constraint |

**Koneksi:** `mysql://root@127.0.0.1:3306` (kredensial dari `.env` lokal; tidak ditulis di dokumen).

---

## 2. Database

| Database | Fungsi | Kondisi |
|---|---|---|
| `ikapi_marketplace` | development lokal | 34 tabel (9 framework + 25 bisnis), 29 migration, batch 1 |
| `ikapi_marketplace_test` | testing terisolasi | 34 tabel, 29 migration; dipakai `RefreshDatabase` |
| `mysql`, `information_schema`, `performance_schema`, `sys` | sistem | tidak disentuh |
| `annpundung`, `blog_laravel`, `db_sipustaka` | proyek lain di instance yang sama | **tidak disentuh** |

Pembuatan database (bila baru): `CREATE DATABASE IF NOT EXISTS ... CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;` — dijalankan hanya di instance lokal proyek.

---

## 3. Konvensi environment

| Konvensi | Nilai |
|---|---|
| Development DB | `ikapi_marketplace` (`.env`) |
| Testing DB | `ikapi_marketplace_test` (dipaksa `phpunit.xml`) |
| Session/cache/queue | `file` / `file` / `sync` (tidak berubah; tabel DB tidak dipakai sampai B6/B3 queue) |
| Timezone | UTC penyimpanan; tampilan Asia/Jakarta (B2 doc 01) |
| Nama tabel/kolom | snake_case plural / snake_case (B2) |
| Migration | `YYYY_MM_DD_HHMMSS_verb_noun_table.php`, satu tanggung jawab per file |

### 3.1 Temuan environment penting

Shell mesin audit mengekspor `APP_ENV=local`. Akibatnya `phpunit.xml` **tidak cukup** memakai `<env>` biasa: nilai `$_ENV` dari shell menang saat Laravel membaca environment, sehingga test sempat mengarah ke `ikapi_marketplace` (dev). Perbaikan yang diterapkan (test infrastructure, B4 §7.3):

- `APP_ENV` dan variabel DB (`DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_URL`) di-set `force="true"` pada `<env>` **dan** `<server>` di `phpunit.xml`.
- Guard di `tests/TestCase.php` menolak test bila `APP_ENV != testing`, host bukan `127.0.0.1/localhost`, atau nama database tidak berakhiran `_test`.

Tanpa kedua hal di atas, `RefreshDatabase` berisiko menghapus database development.

---

## 4. Command setup (untuk anggota tim)

```bash
# 1. dependency (jika belum)
composer install
npm install

# 2. environment
copy .env.example .env      # Windows; sesuaikan DB_USERNAME/DB_PASSWORD lokal
php artisan key:generate

# 3. database (buat jika belum ada)
mysql -u root -e "CREATE DATABASE IF NOT EXISTS ikapi_marketplace CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -e "CREATE DATABASE IF NOT EXISTS ikapi_marketplace_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 4. schema
php artisan migrate

# 5. test (memakai ikapi_marketplace_test, tidak menyentuh DB dev)
php artisan test
```

Catatan: `composer setup` menjalankan `migrate --seed`; seeder bisnis belum ada (B8), jadi sekarang hanya membuat schema. Jangan menjalankan `migrate:fresh` pada database yang berisi data.

---

## 5. Batasan environment

- MySQL dijalankan manual (Laragon) — tidak ada service Docker; anggota memakai instance lokal masing-masing.
- Versi Composer/npm tidak dapat dibaca dari shell audit (bukan blocker schema).
- Node lokal v22 vs README meminta v24 (tidak memengaruhi B4; dicatat B10).
- Tidak ada `.env.testing`; isolasi test dilakukan lewat `phpunit.xml` yang dipaksa (lihat §3.1).
- Database production/staging tidak ada dan tidak disentuh.