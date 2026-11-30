# B5 / 07 — Model Validation Report

---

## 1. Hasil pemeriksaan

| Check | Metode/command | Hasil | Bukti |
|---|---|---|---|
| PHP syntax (25 model, 12 enum) | `php -l` per file | **Passed** | 37/37 "No syntax errors" |
| Formatting | `vendor/bin/pint --test app/Models app/Enums tests/Feature/Models tests/Unit/Enums` | **Passed** | `{"tool":"pint","result":"passed"}` |
| Static analysis | `vendor/bin/phpstan analyse app/Models app/Enums` (level 7, larastan) | **Passed (0 error)** | Semua relasi diberi PHPDoc generik `@return BelongsTo<Related, $this>`, scope `Builder<static>` |
| Model/enum tests | `php artisan test tests/Unit/Enums tests/Feature/Models tests/Feature/Database tests/Feature/ExampleTest.php` | **Passed** | 73 tests, 601 assertions |
| Model↔schema parity | `ModelSchemaParityTest` (runtime) | **Passed** | table mapping, fillable/cast column existence, timestamps, no SoftDeletes, enum casts |
| Runtime MySQL | `RefreshDatabase` pada `ikapi_marketplace_test` | **Verified** | 73 tests jalan di MySQL 8.4.3 |
| Existing app boot | `ExampleTest` GET `/` | **Passed** | frontend tetap 200 |
| Migration regression | B4 schema tests (34) | **Passed** | masih lulus setelah User model diubah |

---

## 2. Model-to-schema parity

| Model | Table exists | PK | Attributes | Casts | Relationships | Result |
|---|---|---|---|---|---|---|
| 25 model | ✅ | `id` (BIGINT) | fillable & cast keys diverifikasi terhadap `information_schema` | enum/integer/datetime/encrypted/array | 73 relasi vs 41 FK | **RUNTIME VERIFIED** |

Tidak ada:
- model merujuk tabel yang tidak ada,
- fillable/cast yang bukan kolom,
- relasi dengan FK fiktif,
- `deleted_at`/SoftDeletes,
- cast float untuk uang,
- `$guarded = []`.

Catatan: `getCasts()` pada model dengan `encrypted` memakai ciphertext di kolom varchar(255); round-trip diuji (`FinanceModelsTest`).

---

## 3. Test yang ditambahkan (39 test, 493 assertion)

| File | Fokus |
|---|---|
| `tests/Unit/Enums/EnumsTest.php` | 12 enum backing values + helper terminal |
| `tests/Feature/Models/ModelSchemaParityTest.php` | mapping tabel, kolom fillable/cast, timestamps, soft delete, enum casts |
| `tests/Feature/Models/IdentityModelsTest.php` | User auth compatibility, enum cast, hidden credential, mass assignment role/status, relasi profil/cart/order |
| `tests/Feature/Models/CatalogModelsTest.php` | publisher→books, pivot kategori `is_primary`, scope published, harga int, `file_path` hidden |
| `tests/Feature/Models/CommerceModelsTest.php` | order→buyer/items/payments, enum order/payment, gateway_status mentah, snapshot harga, scope, notifikasi |
| `tests/Feature/Models/LibraryModelsTest.php` | entitlement ownership/isolation/scope, progress string position, bookmark |
| `tests/Feature/Models/FinanceModelsTest.php` | earning relations/scope/isolation, withdrawal encrypt+hidden, reviewer nullable, history |
| `tests/Feature/Models/ContentModelsTest.php` | review/reply, visible scope, report reporter/handler, content status, scopes agenda/berita |

Test memakai Query Builder + trait fixture test-local (tanpa factory/seeder B8).

---

## 4. Yang tidak dijalankan

| Item | Alasan |
|---|---|
| Full `composer test` (phpstan seluruh `app/`, `database/`, `routes/`) | Scope B5 = model/enum; full run juga memeriksa B4 files & config di luar perubahan ini. Targeted phpstan app/Models+app/Enums = 0 error. |
| Browser QA / visual regression | Di luar B5 |
| Payment gateway, auth, policy tests | Belum diimplementasi |
| Factory/seeder | B8 |

---

## 5. Keterbatasan

- Tidak ada data production; runtime verification hanya DB test lokal.
- Field `encrypted` tidak dapat difilter dengan query equality (didokumentasikan).
- Status transitions tidak ditegakkan model/enum (B7/PIC).
- Model komunitas/deferred tidak ada; PIC terkait tidak memiliki model sampai keputusan.
- `ReviewRating` 4 dimensi belum ada (D-11); model hanya `rating`. Jika disetujui → additive kolom + update model (change proposal).