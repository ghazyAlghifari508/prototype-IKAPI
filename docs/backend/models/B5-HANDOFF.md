# B5 HANDOFF — Model Foundation → B6 Auth

Branch: `feature/backend-foundation`. Baseline commit: `d97f1a2` (B4 schema). Perubahan B5 **belum di-commit** (sesuai instruksi tidak commit).
Runtime: MySQL 8.4.3; DB test `ikapi_marketplace_test`.

---

## A. Phase summary

Fondasi model Eloquent selesai: **25 model** (1 existing `User` dimodifikasi + 24 baru), **12 enum** native, **73 relasi** ber-PHPDoc generik, **18 scope** reusable, **39 test baru (493 assertion)**. Static analysis level 7 untuk `app/Models` + `app/Enums` = **0 error**. Seluruh test model/schema (73 test, 601 assertion) lulus di MySQL.

Tidak ada perubahan migration, schema, route, controller, view, atau config. Tidak ada factory/seeder (B8), tidak ada policy (B7), tidak ada business operation (C-*).

---

## B. Repository state

| Item | Kondisi |
|---|---|
| Branch | `feature/backend-foundation` |
| Baseline commit | `d97f1a2 feat(database): implement B4 business schema migrations and validation` |
| New files | `app/Models/` (24), `app/Enums/` (12), `tests/Feature/Models/` (7), `tests/Unit/Enums/` (1), `docs/backend/models/` (8) |
| Modified files | `app/Models/User.php` |
| Migrations | **tidak berubah** (B4 tetap) |
| Frontend/config/routes | tidak diubah |
| Pre-existing unrelated change | `docs/prompts/p1.md`…`p5.md` (isi prompt B1–B5, di luar B5; tidak disentuh) |
| Commit | belum dilakukan |

---

## C. Canonical model API

| Model | Table | Owner | Enum attr | Relasi kunci | Scope |
|---|---|---|---|---|---|
| User | users | Fadli | role, status | buyerProfile, publisherProfile, cart, orders, entitlements, reviews, contentReports, reviewedPublisherVerifications, reviewedWithdrawals | — |
| BuyerProfile | buyer_profiles | Fadli | — | user | — |
| PublisherProfile | publisher_profiles | Dimas/Devina | status | user, verifications, bankAccounts, books, orderItems, earnings, withdrawals, reviewReplies | approved |
| PublisherVerification | publisher_verifications | Devina | — | publisherProfile, reviewer | — |
| PublisherBankAccount | publisher_bank_accounts | Dimas | — | publisherProfile | — |
| Category | categories | Lydia | — | books (pivot) | — |
| Book | books | Dimas/Vayola | status | publisherProfile, categories, cartItems, orderItems, entitlements, readingProgress, bookmarks, reviews | published, ownedBy |
| Cart | carts | Falih | — | user, items | — |
| CartItem | cart_items | Falih | — | cart, book | — |
| Order | orders | Ghazy | status | buyer, items, payments | forBuyer, withStatus, awaitingPayment |
| OrderItem | order_items | Ghazy | — | order, book, publisherProfile, entitlements, earning, reviews | — |
| Payment | payments | Ghazy | status | order, notifications | withStatus, pending |
| PaymentNotification | payment_notifications | Ghazy | — | payment | — |
| BookEntitlement | book_entitlements | Devina | status | user, book, orderItem | active |
| ReadingProgress | reading_progress | Falih | — | user, book | — |
| Bookmark | bookmarks | Falih | — | user, book | — |
| Review | reviews | Falih | status | user, book, orderItem, reply | visible |
| ReviewReply | review_replies | Dimas | — | review, publisherProfile | — |
| ContentReport | content_reports | Lydia | status | reporter, handler | pending |
| AdminAuditLog | admin_audit_logs | Devina/Lydia | — | actor | — |
| PublisherEarning | publisher_earnings | Dimas | status | publisherProfile, orderItem, withdrawal | available, forPublisher |
| Withdrawal | withdrawals | Dimas/Lydia | status | publisherProfile, reviewer, histories, earnings | forPublisher, withStatus |
| WithdrawalStatusHistory | withdrawal_status_histories | Lydia | from_status, to_status | withdrawal, actor | — |
| Event | events | Lydia | status | creator | published, upcoming |
| NewsArticle | news_articles | Lydia | status | author | published |

---

## D. Enum contract

| Enum | Values |
|---|---|
| `UserRole` | buyer, publisher, admin |
| `AccountStatus` | active, inactive, suspended |
| `PublisherStatus` | pending, approved, rejected |
| `BookStatus` | draft, published, taken_down, archived |
| `OrderStatus` | awaiting_payment, paid, cancelled, expired |
| `PaymentStatus` | pending, paid, failed, expired, cancelled |
| `EntitlementStatus` | active, revoked |
| `WithdrawalStatus` | requested, under_review, approved, rejected, completed |
| `ReviewStatus` | published, hidden, removed |
| `ReportStatus` | pending, actioned, dismissed |
| `EarningStatus` | pending, available, reserved, withdrawn, reversed |
| `ContentStatus` | draft, published, archived |

Lokasi: `app/Enums/<Name>.php`. Semua di-cast di model. **Transisi tidak ditegakkan** (B7/PIC). `Payments.gateway_status` tetap string mentah.

---

## E. Aturan penting untuk B6/B7

1. **Auth compatible**: `User extends Authenticatable`, `Notifiable`, `HasFactory`; hidden `password`/`remember_token`; `password` cast `hashed`; `email_verified_at` cast `datetime`.
2. **Role/status tidak mass-assignable**: payload `role`/`status` diabaikan (diuji). Assignment harus eksplisit/tepercaya.
3. **Encrypted fields** (`PublisherBankAccount.account_number/account_holder`, `Withdrawal.bank_account_number/bank_account_holder`): tidak bisa difilter query equality; jangan buat fitur pencarian rekening.
4. **Uang = integer rupiah**; jangan cast float.
5. **Timestamps**: hanya `created_at` untuk `PaymentNotification`, `Bookmark`, `WithdrawalStatusHistory`, `AdminAuditLog`.
6. **Mass assignment bukan authorization**: policy B7 wajib memeriksa aktor/ownership.
7. **Hidden bukan authorization**: jangan andalkan hidden untuk menyembunyikan data di endpoint yang salah.

---

## F. Test & command

```bash
php artisan test tests/Unit/Enums tests/Feature/Models tests/Feature/Database tests/Feature/ExampleTest.php
# 73 passed, 601 assertions

vendor/bin/phpstan analyse app/Models app/Enums
# 0 errors (level 7)

vendor/bin/pint --test app/Models app/Enums tests/Feature/Models tests/Unit/Enums
# passed
```

Test memakai Query Builder + trait fixture test-local (`CreatesSchemaFixtures`), tanpa factory/seeder.

---

## G. Batas & deferred

| Item | Status |
|---|---|
| Factory/seeder | B8 |
| Auth controllers/routes | B6 |
| Policy/authorization | B7 |
| Business operations (C-09/C-12/C-18) | PIC |
| Komunitas (`communities*`), reading preferences | Tabel tidak ada → model tidak dibuat |
| `BookViewHistory`, `EventRegistration` | Deferred |
| `ReviewRating` 4 dimensi | Tidak ada (D-11); perlu change proposal |
| Status transition enforcement | B7/PIC |
| Invoice/PurchaseHistory | Derived (D-08) |

---

## H. Readiness

**READY FOR B6 WITH NON-BLOCKING OPEN QUESTIONS.**

- B6 dapat memakai `User` (guard standar Laravel), `UserRole` untuk role, `AccountStatus` untuk status akun.
- B6 tidak boleh mengubah schema/model B5 tanpa change proposal additive.
- Pertanyaan non-blocking: efek `AccountStatus::Inactive/Suspended` (D-15), satu role per user (D-01), kebijakan verifikasi email.
- Blocked untuk PIC komunitas: model tidak tersedia sampai G-01 diputuskan.

---

## I. Instruksi ke fase berikutnya

- **B6**: gunakan model yang ada; jangan duplikasi model; jangan menambah kolom tanpa migration additive + pembaruan docs B5.
- **B7**: policy membaca `UserRole`/`AccountStatus`; jangan mengandalkan hidden/mass assignment.
- **B8**: factory wajib memenuhi enum, CHECK constraints, dan kolom NOT NULL; gunakan fixture test B5 sebagai referensi nilai.
- **B9/PIC UI**: jangan menambah global scope yang menyembunyikan data admin; gunakan scope terdaftar.

---

## J. Known limitations

- Tidak ada data production; verifikasi runtime hanya DB test.
- Field terenkripsi tidak dapat difilter.
- Belum ada transisi status.
- Belum ada factory/seeder.
- `docs/prompts/*` perubahan lama bukan bagian B5.

---

## K. Ringkasan bukti

| Bukti | Hasil |
|---|---|
| PHP syntax 25 model + 12 enum | Passed |
| Pint (yang diubah) | Passed |
| PHPStan level 7 (`app/Models`, `app/Enums`) | 0 error |
| Test suite targeted | 73 tests / 601 assertions passed |
| Runtime MySQL | `RefreshDatabase` di `ikapi_marketplace_test` |
| User model backward-compat | `ExampleTest` + B4 schema tests passed |