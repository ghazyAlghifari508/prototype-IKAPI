# B4 HANDOFF — Database Implementation → B5

Branch: `feature/backend-foundation`. Baseline commit: `0102dc36` (B3 docs). Perubahan B4 belum di-commit (B4 §3.6 melarang commit).
Runtime: MySQL 8.4.3 lokal; DB dev `ikapi_marketplace`, DB test `ikapi_marketplace_test`.

---

## A. Phase summary

MySQL dikonfirmasi sebagai database aplikasi (8.4.3, InnoDB, utf8mb4_unicode_ci, strict mode). **26 migration baru** dibuat untuk **25 tabel bisnis final** + 1 additive `users.role/status`. Enam tabel provisional (reading preferences, komunitas) dan tabel deferred (view history, event registration, notifikasi) **tidak** dibuat. Semua migration dijalankan di DB test (fresh/rollback/reapply) dan DB dev (upgrade non-destruktif), lalu diverifikasi lewat `information_schema` dan **34 schema test (108 assertion) lulus**.

---

## B. Repository state

| Item | Kondisi |
|---|---|
| Branch | `feature/backend-foundation` |
| Commit baseline | `0102dc36` (B3) |
| Existing framework migrations | **Retained**: `0001_01_01_000000_create_users_table`, `..._000001_create_cache_table`, `..._000002_create_jobs_table` |
| New migrations | **26** (`2026_11_29_100001` … `100026`) |
| Config changes | **tidak ada** pada `config/*` |
| Test infrastructure | `tests/TestCase.php` guard DB test; `phpunit.xml` memaksa APP_ENV + DB via `env`/`server`; 4 file schema test + trait fixture |
| Frontend | tidak diubah |
| `.env` | tidak diubah |

---

## C. Canonical implemented schema (ringkas)

Detail kolom penuh: `docs/backend/database/04-data-dictionary.md`. Yang wajib diketahui B5:

| Table | PK | FK (jumlah) | Noteworthy constraints/indexes | Owner |
|---|---|---|---|---|
| `users` | id | — | UQ email; role/status default buyer/active; IX role/status | Fadli |
| `buyer_profiles` | id | user (CASCADE) | UQ user_id | Fadli |
| `publisher_profiles` | id | user (RESTRICT) | UQ user_id, UQ slug, IX status/member | Dimas/Devina |
| `publisher_verifications` | id | publisher (CASCADE), reviewer (RESTRICT) | histori append | Devina |
| `publisher_bank_accounts` | id | publisher (RESTRICT) | account_* varchar(255) ciphertext di app | Dimas |
| `categories` | id | — | UQ name, UQ slug | Lydia |
| `books` | id | publisher (RESTRICT) | UQ slug; IX (publisher,status),(status,published_at); FULLTEXT(title,author_name); CHECK diskon 0–100 | Dimas/Vayola |
| `book_categories` | id | book (CASCADE), category (RESTRICT) | UQ(book,category); IX(category,book) | Dimas |
| `carts` | id | user (CASCADE) | UQ user_id | Falih |
| `cart_items` | id | cart (CASCADE), book (RESTRICT) | UQ(cart,book); quantity default 1 | Falih |
| `orders` | id | buyer (RESTRICT) | UQ reference; IX(buyer,status,created_at),(status,payment_expires_at) | Ghazy |
| `order_items` | id | order, book, publisher (RESTRICT) | UQ(order,book); IX(publisher,order), book; CHECK qty ≥1 | Ghazy |
| `payments` | id | order (RESTRICT) | UQ merchant_reference; IX(order,status),(status,expires_at), gateway_tx; CHECK amount>0 | Ghazy |
| `payment_notifications` | id | payment (NULL, RESTRICT) | UQ payload_hash; IX merchant_reference, (result,created_at) | Ghazy |
| `book_entitlements` | id | user, book, order_item (NULL) | UQ(user,book); IX(book,status), order_item | Devina |
| `reading_progress` | id | user, book | UQ(user,book); IX(user,last_read_at); CHECK 0–100 | Falih |
| `bookmarks` | id | user, book | UQ(user,book,position) | Falih |
| `reviews` | id | user, book, order_item (NULL) | UQ(user,book); IX(book,status,published_at),(status,created_at); CHECK rating 1–5 | Falih |
| `review_replies` | id | review (CASCADE), publisher (RESTRICT) | UQ review_id | Dimas |
| `content_reports` | id | reporter, handler (NULL) | polymorphic target **tanpa FK**; IX target/status | Lydia |
| `admin_audit_logs` | id | actor (RESTRICT) | meta JSON nullable; IX | Devina/Lydia |
| `withdrawals` | id | publisher, reviewer (NULL) | IX(publisher,status),(status,requested_at); snapshot bank | Dimas/Lydia |
| `publisher_earnings` | id | publisher, order_item, withdrawal (NULL) | UQ order_item_id; IX(publisher,status),(publisher,available_at); **CHECK net=gross−fee** | Dimas |
| `withdrawal_status_histories` | id | withdrawal (CASCADE), actor (NULL) | IX(withdrawal,created_at) | Lydia |
| `events` | id | creator (NULL) | UQ slug; IX(status,starts_at); CHECK ends≥starts | Lydia |
| `news_articles` | id | author (NULL) | UQ slug; IX(status,published_at) | Lydia |

---

## D. Migration execution status

| Status | Kondisi |
|---|---|
| Migration source created | ✅ 26 file |
| Static checks | ✅ `php -l` 26/26 |
| Executed on MySQL | ✅ test DB + dev DB |
| Fresh install verified | ✅ `migrate:fresh` pada DB test (29 migration) |
| Upgrade verified | ✅ dev DB dari 3 → 29 migration, data existing (0 user) utuh |
| Rollback verified | ✅ `--step=26` menyisakan 9 tabel framework |
| Reapply verified | ✅ kembali 34 tabel |
| Automated tests | ✅ 34 tests / 108 assertions |

---

## E. Instructions for B5 (models)

1. **Model untuk 25 tabel** di §C; **tanpa** model untuk tabel deferred/blocked.
2. Casts: semua `*_at`/`*_on` datetime → `datetime`; `is_primary`, `signature_verified` → `boolean`; `admin_audit_logs.meta` → `array`; `users.password` → `hashed`; rekening (`publisher_bank_accounts.account_number/account_holder`, `withdrawals.bank_account_number/bank_account_holder`) → **encrypted**.
3. Uang tetap integer rupiah; jangan cast ke float.
4. Enum PHP: `UserRole`, `UserStatus`, `PublisherStatus`, `BookStatus`, `OrderStatus`, `PaymentStatus`, `EntitlementStatus`, `WithdrawalStatus`, `ReviewStatus`, `ReportStatus` (nilai persis B2 `07`).
5. Relasi mengikuti B2 `05` (52 FK, 41 implemented); jangan membuat relasi ke tabel yang tidak ada.
6. Soft delete: **tidak ada**; lifecycle lewat status.
7. Sensitive attributes: `password`, `remember_token`, bank fields, `proof_path`, `books.file_path` — jangan di-serialize/di-log.
8. Jangan menambah kolom/status baru; CP-01 (idempotency) masih Requires approval.

---

## F. Future application invariants (bukan DB)

| Invariant | Owner | Phase |
|---|---|---|
| Ownership order/entitlement/review/invoice | B7 policies | B7 |
| Transisi pembayaran & finalisasi atomik (C-12) | Ghazy | PIC |
| Entitlement hanya dari payment terverifikasi (C-13) | Devina/Ghazy | PIC |
| Saldo & reservasi pencairan (C-18) | Dimas/Lydia | PIC |
| `total = sub − disc + fee` saat checkout (C-09) | Ghazy | PIC |
| Parent reply satu topik | (komunitas) | Blocked |
| Idempotency checkout | Ghazy | Pending CP-01 |

---

## G. Deferred & blocked schema

| Area | Status | Alasan | Dampak |
|---|---|---|---|
| `reading_preferences*` | Provisional | G-09 tanpa PIC | Preferensi onboarding tetap demo sampai keputusan |
| `communities*` (4) | Blocked | G-01 tanpa PIC | 5 halaman komunitas tetap demo |
| `book_view_histories` | Deferred | G-05 | UC-27 tidak diimplementasi |
| `event_registrations` | Deferred | BR-43 | Tombol daftar event tetap UI-only |
| Notifikasi email | Deferred | G-11 | B6 memakai queue/mail |
| Idempotency key order | Requires approval | CP-01 | C-09 memakai session key |
| Rating 4 dimensi | Requires approval | D-11 | Kolom tambahan nanti (additive) |

---

## H. Readiness status

**READY FOR B5 WITH NON-BLOCKING OPEN QUESTIONS.**

- 25 tabel final sudah ada dan terverifikasi di MySQL; data dictionary B2 cocok dengan actual schema (satu penyesuaian check yang terdokumentasi).
- B5 dapat membuat seluruh model final, relasi, cast, dan enum sekarang.
- Pertanyaan terbuka (CP-01, D-11, fee/minimum, komunitas) tidak menghalangi model inti; dampaknya hanya pada penambahan kolom/domain di masa depan (additive).
- **Batasan runtime:** verifikasi dilakukan pada MySQL lokal 8.4.3; CI GitHub belum dijalankan pada B4, dan tidak ada database production yang disentuh.