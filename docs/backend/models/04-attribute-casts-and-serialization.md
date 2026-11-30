# B5 / 04 — Attribute Casts, Mass Assignment & Serialization

---

## 1. Cast inventory (ringkas)

| Model | Attribute | DB type | Cast | Alasan |
|---|---|---|---|---|
| User | `email_verified_at` | timestamp | `datetime` | waktu verifikasi |
| User | `password` | varchar | `hashed` | hash otomatis (framework) |
| User | `role` | varchar(20) | `UserRole` | enum identity |
| User | `status` | varchar(20) | `AccountStatus` | enum akun |
| PublisherProfile | `status`, `approved_at` | varchar/datetime | `PublisherStatus`, `datetime` | approval lifecycle |
| PublisherBankAccount | `account_number`, `account_holder` | varchar(255) | `encrypted` | data bank sensitif |
| PublisherBankAccount | `is_primary`, `verified_at` | boolean/datetime | `boolean`, `datetime` | — |
| Book | `price`, `discount_percent`, `page_count` | int/tinyint/smallint | `integer` | uang & angka |
| Book | `status`, `published_at` | varchar/datetime | `BookStatus`, `datetime` | — |
| CartItem | `quantity`, `added_at` | smallint/datetime | `integer`, `datetime` | — |
| Order | `status` | varchar | `OrderStatus` | — |
| Order | `subtotal`, `discount_total`, `service_fee`, `total` | int unsigned | `integer` | **uang = integer rupiah** |
| Order | `payment_expires_at`, `paid_at`, `cancelled_at` | datetime | `datetime` | — |
| OrderItem | `unit_price`, `quantity`, `discount_amount`, `subtotal`, `platform_fee_amount`, `publisher_earning_amount` | int | `integer` | snapshot + fee |
| Payment | `status` | varchar | `PaymentStatus` | internal saja |
| Payment | `amount` | int unsigned | `integer` | — |
| Payment | `expires_at`, `paid_at`, `last_verified_at` | datetime | `datetime` | — |
| PaymentNotification | `gross_amount`, `signature_verified`, `processed_at`, `created_at` | int/bool/datetime | `integer`, `boolean`, `datetime` | — |
| BookEntitlement | `status`, `granted_at`, `revoked_at` | varchar/datetime | `EntitlementStatus`, `datetime` | — |
| ReadingProgress | `progress_percent`, `last_read_at`, `completed_at` | tinyint/datetime | `integer`, `datetime` | posisi tetap string |
| Bookmark | `created_at` | timestamp | `datetime` | — |
| Review | `status`, `rating`, `published_at` | varchar/tinyint/datetime | `ReviewStatus`, `integer`, `datetime` | — |
| ContentReport | `status`, `target_id`, `handled_at` | varchar/bigint/datetime | `ReportStatus`, `integer`, `datetime` | target polymorphic |
| AdminAuditLog | `meta`, `target_id`, `created_at` | json/bigint/timestamp | `array`, `integer`, `datetime` | — |
| PublisherEarning | `status`, money fields, `available_at` | varchar/int/datetime | `EarningStatus`, `integer`, `datetime` | — |
| Withdrawal | `status`, `amount`, bank snapshots, datetimes | varchar/int/varchar/datetime | `WithdrawalStatus`, `integer`, `encrypted`, `datetime` | — |
| WithdrawalStatusHistory | `from_status`, `to_status`, `created_at` | varchar/timestamp | `WithdrawalStatus` (nullable), `datetime` | — |
| Event | `status`, `fee`, `starts_at`, `ends_at`, `published_at` | varchar/int/datetime | `ContentStatus`, `integer`, `datetime` | — |
| NewsArticle | `status`, `published_at` | varchar/datetime | `ContentStatus`, `datetime` | — |

Tidak ada cast `float`/`double` untuk uang.

---

## 2. Uang

- Semua nilai moneter: **integer rupiah** (`INT UNSIGNED`), cast `integer`.
- Test membuktikan nilai tetap `int` setelah save/reload dan tidak berubah oleh perubahan harga katalog (snapshot order item).
- Fee/earning `NULL`/0 sampai keputusan D-12; model tidak mengisi nilai kebijakan.

---

## 3. Waktu

- `datetime` untuk kolom bisnis (`paid_at`, `expires_at`, dst.).
- Model dengan hanya `created_at`: `PaymentNotification`, `Bookmark`, `WithdrawalStatusHistory`, `AdminAuditLog` → `public const UPDATED_AT = null;`.
- Tidak ada soft delete; tidak ada `deleted_at`.

---

## 4. Enkripsi

| Field | Cast | Catatan |
|---|---|---|
| `publisher_bank_accounts.account_number` | `encrypted` | ciphertext disimpan di varchar(255); test memverifikasi ciphertext ≠ plaintext dan round-trip benar → `APP_KEY` wajib stabil |
| `publisher_bank_accounts.account_holder` | `encrypted` | idem |
| `withdrawals.bank_account_number` / `bank_account_holder` | `encrypted` | snapshot rekening |

Konsekuensi yang didokumentasikan: field terenkripsi **tidak bisa** difilter/diurutkan dengan query equality biasa (B5 §11). Pencarian berdasarkan rekening tidak didukung.

---

## 5. Hidden & serialization

| Model | Hidden | Alasan |
|---|---|---|
| User | `password`, `remember_token` | kredensial (existing) |
| Book | `file_path` | aset e-book terlindungi |
| PublisherBankAccount | `account_number` | data bank |
| Withdrawal | `bank_account_number`, `proof_path` | rekening & bukti transfer |

Test serialization memastikan field tersebut tidak muncul di `toArray()`. Hidden **bukan** pengganti authorization: pembatasan akses tetap di B7/controller.

---

## 6. Mass assignment boundaries

| Model | Field yang **tidak** mass-assignable (trusted/internal) |
|---|---|
| User | `role`, `status` (diverifikasi test: payload `role=admin/status=inactive` diabaikan) |
| PublisherProfile | `status`, `approved_at` |
| BookEntitlement | `status`, `revoked_at` |
| Order | `status` |
| Payment | `status` |
| Review | `status` |
| ContentReport | `status`, `handled_by_user_id`, `handled_at` |
| PublisherEarning | `status`, `withdrawal_id` |
| Withdrawal | `status` |

Field sistem lain (mis. `paid_at`, `total`) dapat diisi oleh operasi bisnis tepercaya; **mass assignment bukan authorization**. Kontrak B3 tetap menetapkan siapa yang boleh menulis apa (C-12/C-18), dan policy ditegakkan B7.

Tidak ada model dengan `$guarded = []`.

---

## 7. Atribut turunan

Tidak ada accessor yang mengubah data bisnis, tidak ada `$appends`, tidak ada accessor yang mengganti snapshot harga dengan harga katalog saat ini.