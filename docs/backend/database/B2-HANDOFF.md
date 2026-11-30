# B2 HANDOFF — Entry Point untuk B3/B4/B5

Branch: `feature/backend-foundation`. Baseline: commit `0aff4158` (B1 audit) + dokumen B2 ini (belum di-commit sesuai B2 §3.5).
Fase: **design-only** — tidak ada migration, model, enum, auth, atau perubahan UI.

---

## A. Phase summary

Database blueprint selesai untuk seluruh domain inti: **8 tabel framework dipertahankan + 31 tabel bisnis** (25 final, 6 provisional). Desain memakai satu sumber kebenaran per transaksi: `orders` → `order_items` (snapshot) → `payments` (attempts) → `book_entitlements` + `publisher_earnings` → `withdrawals`. Invoice dan seluruh statistik diturunkan dari data transaksi, bukan tabel duplikat.

Dua domain berstatus provisional: preferensi bacaan (tanpa PIC) dan komunitas (tanpa PIC). Satu tabel ditunda: riwayat dilihat.

---

## B. Requirement baseline

- `docs/backend/audit/` (15 dokumen B1) — readiness: `READY FOR B2 WITH NON-BLOCKING OPEN QUESTIONS`.
- `docs/spec/SCENARIO USE CASE_TERBARU.docx` (UC-01..45), `USE CASE.drawio` (UC-46), ERD/Skema Relasi lama, BPMN AS-IS/TO-BE, Proposal Abdimas.
- Pembagian PIC resmi: 8 PIC, 46 UC (B1 `03`).

---

## C. Finalized database domains

| Domain | Tabel | Status |
|---|---|---|
| Identity & Access | `users` (+`role`,`status`), `buyer_profiles`, `password_reset_tokens`, `sessions` | Final |
| Preferences | `reading_preferences`, `reading_preference_categories` | Provisional (G-09) |
| Publisher | `publisher_profiles`, `publisher_verifications`, `publisher_bank_accounts` | Final |
| Catalog | `categories`, `books`, `book_categories` | Final |
| Cart | `carts`, `cart_items` | Final |
| Orders | `orders`, `order_items` | Final |
| Payments | `payments`, `payment_notifications` | Final (field gateway provisional) |
| Library & Reader | `book_entitlements`, `reading_progress`, `bookmarks` | Final |
| Reviews & Moderation | `reviews`, `review_replies`, `content_reports`, `admin_audit_logs` | Final (bentuk rating pending D-11) |
| Publisher Finance | `publisher_earnings`, `withdrawals`, `withdrawal_status_histories` | Final (nilai fee/minimum pending) |
| Literacy Content | `events`, `news_articles` | Final |
| Community | `communities`, `community_members`, `community_topics`, `community_replies` | Provisional (G-01) |
| Framework infra | `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `sessions`, `password_reset_tokens` | Retained |

---

## D. Schema summary

| Tabel | Tanggung jawab | PK | Domain owner | Dependent tables | Key constraints |
|---|---|---|---|---|---|
| `users` | Akun & role | id | Fadli | semua | UQ(email); IX(role,status) |
| `buyer_profiles` | Profil pembeli | id | Fadli | — | UQ(user_id) |
| `reading_preferences` | Preferensi onboarding | id | — | `reading_preference_categories` | UQ(user_id) |
| `reading_preference_categories` | Minat kategori | id | — | — | UQ(pref_id,category_id) |
| `publisher_profiles` | Profil + status penerbit | id | Dimas/Devina | books, bank, verifications, earnings, withdrawals, reviews | UQ(user_id), UQ(slug) |
| `publisher_verifications` | Histori approval | id | Devina | — | FK publisher/user |
| `publisher_bank_accounts` | Rekening | id | Dimas | — | FK publisher |
| `categories` | Taksonomi | id | Lydia | book_categories, reading_pref_categories | UQ(name), UQ(slug) |
| `books` | Buku + file | id | Dimas | cart_items, order_items, book_categories, entitlements, progress, bookmarks, reviews | UQ(slug); IX(status,published_at) |
| `book_categories` | Buku↔kategori | id | Dimas/Vayola | — | UQ(book_id,category_id) |
| `carts` | Keranjang aktif | id | Falih | cart_items | UQ(user_id) |
| `cart_items` | Item keranjang | id | Falih | — | UQ(cart_id,book_id) |
| `orders` | Header pesanan | id | Ghazy | order_items, payments | UQ(reference); IX(buyer,status,created_at) |
| `order_items` | Snapshot baris + penerbit | id | Ghazy | entitlements, earnings, reviews | UQ(order_id,book_id) |
| `payments` | Percobaan bayar | id | Ghazy | payment_notifications | UQ(merchant_reference) |
| `payment_notifications` | Callback + dedupe | id | Ghazy | — | UQ(payload_hash) |
| `book_entitlements` | Hak baca | id | Devina | — | UQ(user_id,book_id) |
| `reading_progress` | Posisi baca | id | Falih | — | UQ(user_id,book_id) |
| `bookmarks` | Penanda halaman | id | Falih | — | UQ(user_id,book_id,position) |
| `reviews` | Ulasan | id | Falih | review_replies, content_reports(target) | UQ(user_id,book_id); CHECK rating 1–5 |
| `review_replies` | Balasan penerbit | id | Dimas | — | UQ(review_id) |
| `content_reports` | Laporan konten | id | Lydia | — | IX(target_type,target_id,status) |
| `admin_audit_logs` | Audit admin | id | Devina/Lydia | — | IX(actor,created_at) |
| `publisher_earnings` | Pendapatan per item | id | Dimas | — | UQ(order_item_id) |
| `withdrawals` | Pengajuan pencairan | id | Dimas/Lydia | publisher_earnings, histories | IX(status,requested_at) |
| `withdrawal_status_histories` | Audit status | id | Lydia | — | FK withdrawal |
| `events` | Agenda | id | Lydia | — | UQ(slug); CHECK ends>=starts |
| `news_articles` | Berita | id | Lydia | — | UQ(slug) |
| `communities` | Direktori komunitas | id | — (**blocked**) | members, topics | UQ(slug) |
| `community_members` | Keanggotaan | id | — | — | UQ(community_id,user_id) |
| `community_topics` | Topik | id | — | community_replies | IX(community,status,created_at) |
| `community_replies` | Balasan nested | id | — | self | IX(topic_id,created_at) |

Kolom lengkap: `04-data-dictionary.md`. Relasi & delete behavior: `05-relationships-and-constraints.md`.

---

## E. Provisional & deferred

| Item | Status | Alasan | Syarat final |
|---|---|---|---|
| `reading_preferences*` | Provisional | Tidak ada UC/PIC (G-09) | Penetapan pemilik atau penghapusan fitur |
| `communities`, `community_members`, `community_topics`, `community_replies` | **Blocked (ownership)** | B1 G-01 | Penetapan PIC komunitas |
| `reviews` bentuk rating | Provisional | UC-20 (4 skala) vs UI (1 bintang), D-11 | Keputusan produk |
| Kolom `platform_fee_amount`/`publisher_earning_amount`, `service_fee` | Value pending | D-12 | Penetapan fee |
| `withdrawals` minimum/`proof_path` actor | Value/actor pending | D-13/D-14 | Keputusan bisnis |
| `book_view_histories` | **Deferred** (tidak dibuat) | UC-27 vs fitur dihapus (G-05) | Keputusan produk |
| `event_registrations` | **Deferred** | BR-43 tanpa UC | Keputusan produk |
| Tabel notifikasi/email | Deferred | G-11 | B6 |
| Refund/revocation | Deferred | G-24/D-17 | Keputusan bisnis |

---

## F. Critical relationships

1. `orders.buyer_user_id → users` (RESTRICT) — histori tidak boleh hilang.
2. `order_items.(order_id, book_id, publisher_profile_id)` — satu baris per buku, atribusi penerbit.
3. `payments.order_id` 1:N + `merchant_reference` UNIQUE — retry tanpa duplikasi.
4. `payment_notifications.payload_hash` UNIQUE — idempotency callback.
5. `book_entitlements (user_id, book_id)` UNIQUE + `order_item_id` — akses buku terverifikasi.
6. `publisher_earnings.order_item_id` UNIQUE — pendapatan sekali.
7. `withdrawals` snapshot rekening + `publisher_earnings.withdrawal_id` — reservation dana.
8. `community_replies.parent_reply_id` self-FK — nested reply (invariant lintas kolom di aplikasi).

---

## G. Payment & finance design

- Order 1:N payments (attempts), status terpisah; `orders.status` hanya berubah ke `paid` setelah settlement terverifikasi.
- Fulfillment atomik: `payments.paid` + `orders.paid` + entitlements + earnings, dalam satu transaksi.
- Earning per item: `gross − fee = net`; available = agregasi; reservation saat withdrawal; restore saat reject.
- Idempotency berlapis: unique hash, guard `status='pending'`, unique entitlement/earning.
- Tidak ada penyimpanan server key/kartu/CVV; payload gateway disimpan ternormalisasi + hash.

Detail: `08-payment-and-financial-architecture.md`.

---

## H. State machines

`users.status` · `publisher_profiles.status` · `books.status` · `orders.status` · `payments.status` · `book_entitlements.status` · `withdrawals.status` · `reviews.status` · `community_*` status. Tabel transisi + invariant I-01..I-20 di `07-state-machines-and-invariants.md`.

---

## I. Ownership boundaries

Fadli: users/profil pembeli. Dimas: profil penerbit (data), rekening, buku, balasan ulasan. Devina: status penerbit, audit akun, entitlement (via fulfillment), invoice (derive). Ghazy: orders, items, payments, notifications. Falih: carts, reviews, progress, bookmarks. Lydia: kategori, moderasi buku, laporan konten, pencairan (status), event/berita. Vayola & Aprila: read-only + query. Matriks lengkap: `09-data-ownership-matrix.md`.

---

## J. Instructions for B3 (integration contracts)

Rancang kontrak untuk:

1. **Cart → Checkout:** payload server-side, validasi ketersediaan/harga, pembuatan order + items + expiry.
2. **Order → Payment:** pembuatan attempt (merchant_reference), retry, expiry job, guard status.
3. **Callback → Fulfillment:** verifikasi signature/amount, dedupe, transaksi atomik, efek idempotent.
4. **Verified payment → Entitlement & Finance:** satu transaksi; larangan efek parsial.
5. **Invoice & purchase history:** query shape, authorization, status display; tanpa tabel baru.
6. **Publisher ↔ Admin:** approval, verifikasi rekening, pencairan (reservation/complete/reject).
7. **Identity & authorization:** role/status/ownership policies (B6/B7).
8. **Shared ownership:** pemisahan controller/route per domain (B1 doc 10) dan pemisahan cart↔payment UI/JS.
9. **Gateway field mapping:** verifikasi nama status/field Midtrans terhadap dokumentasi resmi; jangan tebak.

---

## K. Instructions for B4 (migration)

- Urutan 34 langkah (doc 10); `withdrawals` sebelum `publisher_earnings`.
- Pertahankan 8 tabel framework; kolom `users.role/status` additive.
- Terapkan 52 FK, 25 unique, 6 CHECK, index doc 06.
- **Jangan** implementasikan tabel yang berstatus deferred; tunda komunitas sampai G-01.
- Verifikasi FULLTEXT & CHECK pada MySQL 8.4 lokal + CI.
- Rollback = urutan terbalik; jangan memakai `SET FOREIGN_KEY_CHECKS=0`.

---

## L. Instructions for B5 (models)

Model yang diharapkan (satu per tabel bisnis), relasi sesuai doc 05, cast: `email_verified_at`, `published_at`, `starts_at`, `ends_at`, `paid_at`, `expires_at`, `granted_at`, `revoked_at`, `available_at`, `requested_at`, `reviewed_at`, `completed_at`, `last_read_at`, `last_verified_at`, `processed_at` → `datetime`; `meta` → `array`; `is_primary`, `signature_verified` → `boolean`; `password` → `hashed`; encrypted cast untuk rekening (`account_number`, `bank_account_number`, `bank_account_holder`).
Enum aplikasi: role, user status, publisher status, book status, order status, payment status, entitlement status, withdrawal status, review status, report status.
Scope query: buku terbit, order milik buyer, entitlement aktif, earnings available, antrean withdrawal, laporan pending.

---

## M. Open decisions

| ID | Keputusan | Blocker |
|---|---|---|
| Q-01/D-12 | Fee platform | Nilai; tidak mengubah struktur |
| Q-02/D-13 | Minimum pencairan | Nilai |
| Q-03/D-14 | Pengunggah bukti | Alur Lydia/Dimas |
| Q-04/D-11 | Bentuk ulasan | **Schema reviews final** |
| Q-05/D-18 | Kapan earning available | Saldo |
| Q-06/D-17 | Refund/revocation | Fitur |
| Q-07/D-15 | Efek status akun | B6/B7 |
| Q-08/D-20 | Alamat pembeli | Ringan |
| Q-09/G-01 | Pemilik komunitas | **Implementasi 4 tabel** |
| Q-10/G-05 | Riwayat dilihat | 1 tabel deferred |
| Q-11/BR-43 | Registrasi event | 1 tabel deferred |
| Q-12/D-01 | Multi-role | **Struktur identity** |

---

## N. Readiness status

**PARTIALLY READY — SPECIFIC DOMAINS BLOCKED.**

- **Siap untuk B3/B4/B5:** identity (dengan asumsi D-01 diterima), publisher, catalog, cart, orders, payments, library/reader, reviews (rating tunggal), finance/withdrawal, content — 25 tabel final + 52 FK.
- **Terblokir:** tabel komunitas (G-01), bentuk rating 4 dimensi (D-11) bila dipilih, nilai fee/pencairan (D-12/D-13), multi-role (D-01) bila ditolak.
- **Blocked tidak menghalangi** kontrak & migration domain inti; B3 boleh berjalan paralel dengan keputusan bisnis di atas.