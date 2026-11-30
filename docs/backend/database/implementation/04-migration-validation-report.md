# B4 / 04 — Migration Validation Report

Semua eksekusi dilakukan pada MySQL lokal 8.4.3. Database development berisi **0 baris user** saat migrasi (diverifikasi), database test diverifikasi disposable sebelum operasi destruktif.

---

## 1. Hasil per skenario

| Test scenario | Command / method | Result | Evidence |
|---|---|---|---|
| Preflight environment | `php -v`, `php -m`, `mysql --version`, `SELECT VERSION()` | Passed | PHP 8.4.27, pdo_mysql, MySQL 8.4.3 |
| Static syntax 26 migration | `php -l` per file | Passed | 26/26 "No syntax errors" |
| Effective test target | `APP_ENV=testing DB_DATABASE=ikapi_marketplace_test php artisan db:show` | Passed | database `ikapi_marketplace_test`, host 127.0.0.1 |
| **Fresh install** (test DB) | `APP_ENV=testing DB_DATABASE=ikapi_marketplace_test php artisan migrate:fresh --force` | **Passed** | 29 migration DONE (3 framework + 26 baru) |
| Repeated execution | `... php artisan migrate --force` (ulang) | Passed | `INFO Nothing to migrate.` |
| **Upgrade** (dev DB existing 3 migration) | `php artisan migrate --force` | **Passed** | 26 migration baru DONE; users 0 baris tetap; 34 tabel |
| Physical schema inspection | `information_schema` queries | Passed | 34 tabel, 41 FK, 22 unique bisnis (+1 framework), 7 CHECK, 1 FULLTEXT, 0 float/decimal, InnoDB/utf8mb4 |
| **Rollback 26 business migrations** | `... migrate:rollback --step=26 --force` | **Passed** | Tersisa 9 tabel framework + 3 migration framework; kolom users.role/status hilang |
| **Reapply** setelah rollback | `... php artisan migrate --force` | **Passed** | Kembali 34 tabel, 29 migration |
| Automated schema tests | `php artisan test tests/Feature/Database tests/Feature/ExampleTest.php` | **Passed** | 34 tests, 108 assertions |
| Route smoke (existing app) | termasuk `ExampleTest` `GET /` | Passed | 200 (frontend tetap jalan) |

---

## 2. Detail fresh install

```
Dropping all tables ... DONE
Creating migration table ... DONE
0001_01_01_000000_create_users_table ... DONE
0001_01_01_000001_create_cache_table ... DONE
0001_01_01_000002_create_jobs_table ... DONE
2026_11_29_100001_add_role_and_status_to_users_table ... DONE
... (24 create table berikutnya) ...
2026_11_29_100026_create_news_articles_table ... DONE
```

Tidak ada error DDL, tidak ada FK gagal, tidak ada implicit-commit partial failure.

---

## 3. Rollback & reapply

| Langkah | Hasil |
|---|---|
| Setelah rollback `--step=26` | tabel: `cache, cache_locks, failed_jobs, job_batches, jobs, migrations, password_reset_tokens, sessions, users` |
| Migrations tersisa | 3 framework migration (batch 1) |
| Kolom `users.role/status` | terhapus oleh `down()` additive migration |
| Setelah re-apply | 34 tabel, 29 migration |

Rollback menghapus tabel dalam urutan reverse dependency; tidak ada FK error. Rollback **tidak** mengklaim data-safe (data tabel bisnis tentu hilang), tetapi schema kembali konsisten.

---

## 4. Automated tests

| File | Fokus | Hasil |
|---|---|---|
| `tests/Feature/Database/SchemaStructureTest.php` | 34 tabel, tabel deferred tidak ada, default role/status, uang integer, engine/collation, FULLTEXT | 6 pass |
| `tests/Feature/Database/ReferentialIntegrityTest.php` | FK order item/payment, RESTRICT publisher/order/user/book, CASCADE review reply & cart item | 8 pass |
| `tests/Feature/Database/CommerceConstraintsTest.php` | unique reference/merchant/order item/entitlement/review/cart/book-category/bookmark, CHECK qty/amount/rating | 11 pass |
| `tests/Feature/Database/FinancialConstraintsTest.php` | unique earning, CHECK net formula, RESTRICT order item, withdrawal default, CASCADE history, CHECK event/progress/discount | 8 pass |
| `tests/Feature/ExampleTest.php` (existing) | aplikasi tetap boot & halaman utama 200 | 1 pass |

**Total: 34 tests, 108 assertions, 0 failure.**

Test memakai Query Builder (tanpa model/factory B5) dan `RefreshDatabase` ke `ikapi_marketplace_test`; guard `tests/TestCase.php` mencegah eksekusi ke DB dev.

---

## 5. Isolasi & keamanan eksekusi

| Aspek | Bukti |
|---|---|
| DB dev berisi data? | `SELECT COUNT(*) FROM users` = 0; hanya 9 tabel framework sebelum migrasi |
| Operasi destruktif | Hanya `migrate:fresh` pada `ikapi_marketplace_test` setelah verifikasi nama/host/APP_ENV |
| DB lain | `annpundung`, `blog_laravel`, `db_sipustaka` tidak disentuh |
| Kredensial | tidak dicetak; `.env` tidak diubah |
| Destructive guard | `phpunit.xml` memaksa APP_ENV/DB; `tests/TestCase.php` menolak target non-test |
| Operasi Git | tidak ada commit/push/reset; hanya `git status/rev-parse/log` |

---

## 6. Yang **tidak** dieksekusi

| Item | Alasan |
|---|---|
| CI GitHub Actions | Tidak dijalankan lokal; workflow akan menjalankan `migrate --force` pada MySQL service (perubahan schema kompatibel) |
| Production/staging | Tidak ada |
| Midtrans sandbox / payment E2E | Di luar B4 |
| Browser QA | Di luar B4 |
| `migrate:fresh` pada DB dev | Dilarang oleh B4 §3.7 |

---

## 7. Kesimpulan validasi

Migration source, fresh install, upgrade, rerun, rollback, reapply, inspeksi schema, dan automated constraint tests **lulus pada MySQL 8.4.3 lokal**. Status runtime: **verified on local MySQL**, bukan sekadar static review.