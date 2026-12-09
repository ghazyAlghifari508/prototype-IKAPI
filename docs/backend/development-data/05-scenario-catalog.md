> **Retired:** the B8 development dataset and its per-domain seeders were replaced by a minimal three-account `DevelopmentSeeder`. See `docs/backend/development-data/04-development-accounts.md`. This document is kept as a historical record.

# B8 / 05 — Development Scenario Catalog

Semua record di bawah berasal dari **development seeding**, bukan transaksi Midtrans nyata. Status "runtime verified" berarti diuji pada MySQL `ikapi_marketplace_test` melalui suite B8.

## 1. Cara menemukan data

| Yang dicari | Cara |
|---|---|
| Akun | `users.email` pada `04-development-accounts.md` |
| Buku | `books.slug` (contoh `laskar-aksara-pasundan`) |
| Pesanan | `orders.reference` (`DEV-ORD-0001` … `DEV-ORD-0010`) |
| Pembayaran | `payments.merchant_reference` (`DEV-PAY-0001` … `DEV-PAY-0012`) |
| Penerbit | `publisher_profiles.slug` |
| Pencairan | `withdrawals` berdasarkan publisher + amount |
| Ulasan | `reviews` berdasarkan user + book |

Jangan mengandalkan ID auto-increment. ID berbeda antar-laptop; identifier bisnis di atas stabil.

Setiap baris skenario memakai field bersama berikut: **purpose** = nama/kolom Name; **required account/role/status** = tabel akun di `04-development-accounts.md`; **related records + stable identifiers** = kolom Records; **expected persisted condition** = kolom Condition/Expected; **expected authorization** = kolom Expected behavior; **how to locate** = §1; **how to use** = baca record melalui model/route terkait; **missing feature implementation** dan **known limitations** = §12; **runtime verification status** = kolom Status. Baris yang membutuhkan penjelasan khusus menuliskannya langsung.

## 2. Identity scenarios

| ID | Name / purpose | Account | Persisted condition | Expected authorization | PIC / UC | Status |
|---|---|---|---|---|---|---|
| ACC-ADMIN | Administrator aktif | `admin@example.test` | role admin, active, no profiles | full approved admin capabilities; no buyer/publisher profile | Devina, Lydia / UC-39–41, 42–46 | verified |
| BUYER-A | Buyer inti | `buyer.a@example.test` | buyer active, verified, profile | own cart/orders/library/reviews | Fadli, Falih, Ghazy, Aprila | verified |
| BUYER-B | Buyer kedua | `buyer.b@example.test` | buyer active, verified, profile | only own records; denied Buyer A records | Fadli, Ghazy, Devina | verified |
| BUYER-EMPTY | Buyer tanpa pembelian | `buyer.empty@example.test` | buyer active; empty cart/library/history | cannot read books without entitlement | Devina, Falih | verified |
| BUYER-INACTIVE | Akun nonaktif | `buyer.inactive@example.test` | buyer inactive | login denied; running session revoked by middleware | Fadli, Devina | verified |
| BUYER-SUSPENDED | Akun suspended | `buyer.suspended@example.test` | buyer suspended | login denied | Fadli, Devina | verified |
| BUYER-UNVERIFIED | Email belum terverifikasi | `buyer.unverified@example.test` | active, `email_verified_at = null` | login works (B6 does not require verification); verification UI scenario | Fadli | data available |

## 3. Publisher scenarios

| ID | Name | Account / slug | Condition | Expected behavior | PIC / UC | Status |
|---|---|---|---|---|---|---|
| PUB-01 | Approved publisher A | `publisher.a@example.test` / `kiblat-buku-utama` | approved, 4 books, 1 bank, finance history | portal access; only own books/earnings/withdrawals | Dimas, Lydia | verified |
| PUB-02 | Approved publisher B | `publisher.b@example.test` / `upi-press` | approved, 4 published + 1 draft, bank, approved withdrawal | portal access; isolated from A | Dimas | verified |
| PUB-03 | Approved publisher C | `publisher.c@example.test` / `itb-press` | approved, 2 published + 1 draft, bank, under-review and rejected withdrawals | portal access; isolated | Dimas | verified |
| PUB-04 | Approved publisher D | `publisher.d@example.test` / `geger-sunten` | approved, 3 published + 1 taken_down, bank, **no sales/withdrawals** | empty finance state | Dimas, Aprila | verified |
| PUB-05 | Pending publisher | `publisher.pending@example.test` / `angkasa-bandung` | profile pending, no verification, no bank | login ok; `/penerbit` redirects to status; no create capability | Fadli, Devina | verified |
| PUB-06 | Rejected publisher | `publisher.rejected@example.test` / `pustaka-pelangi` | profile rejected + rejected verification with reason | login ok; portal denied; status page shows rejection | Fadli, Devina | verified |

## 4. Catalog scenarios

| ID | Name / purpose | Records | Expected condition | PIC / UC | Status |
|---|---|---|---|---|---|
| CAT-01 | Sastra & Fiksi | `sastra-fiksi` | 4+ published books across publishers | Vayola / UC-04–06 | verified |
| CAT-02 | Pendidikan | `pendidikan` | includes primary and secondary assignments | Vayola | verified |
| CAT-03 | Budaya & Tradisi | `budaya-tradisi` | filter/pagination scenario | Vayola | verified |
| CAT-04 | Bisnis & Ekonomi | `bisnis-ekonomi` | price range 49.000–74.000 | Vayola | verified |
| BOOK-01 | Laskar Aksara Pasundan | `laskar-aksara-pasundan`, Kiblat, 45.000 | published, cover `covers/laskar-aksara-pasundan.jpg`, 2 reviews | Vayola, Falih | verified |
| BOOK-02 | Pendidikan Karakter Sunda | `pendidikan-karakter-sunda`, UPI, 58.000 | published, owned by Buyer A, review, progress/bookmarks | Vayola, Falih | verified |
| BOOK-03 | Bumi Parahyangan | `bumi-parahyangan-narasi-alam`, ITB, 74.000 | published, owned by Buyer B | Vayola, Devina | verified |
| BOOK-04 | Antologi Puisi Lembayung | `antologi-puisi-lembayung`, Geger, 38.000 | published, inside failed payment order | Vayola | verified |
| BOOK-05 | Menelusuri Jejak Sejarah Priangan | `menelusuri-jejak-sejarah-priangan`, Kiblat, current 52.000 | published; historical order snapshot 42.000 | Ghazy, Aprila | verified |
| BOOK-06 | Strategi Wirausaha Kreatif | `strategi-wirausaha-kreatif-era-digital`, ITB, 62.000 | published, owned by Buyer A, available earning | Vayola, Dimas | verified |
| BOOK-07 | Manajemen Keuangan UMKM | `manajemen-keuangan-umkm-daerah`, UPI, 49.000 | published, pending payment order | Ghazy | verified |
| BOOK-08 | Kamus Undak Usuk Basa Sunda | `kamus-undak-usuk-basa-sunda`, Geger, 48.000 | published, cancelled order | Vayola | verified |
| BOOK-09 | Ekonomi Kerakyatan Jawa Barat | `ekonomi-kerakyatan-jawa-barat`, UPI, 65.000 | published, inside Buyer B cart | Vayola, Falih | verified |
| BOOK-10 | Filsafat Silih Asih Silih Asuh | `filsafat-silih-asih-silih-asuh`, Kiblat, 42.000 | published, expired order | Vayola | verified |
| BOOK-11 | Metodologi Penelitian Bahasa Daerah | `metodologi-penelitian-bahasa-daerah`, UPI, 56.000 | published, retry-order scenario | Vayola, Ghazy | verified |
| BOOK-12 | Kumpulan Cerpen Pasundan Kiwari | `kumpulan-cerpen-pasundan-kiwari`, Geger, 39.000 | published | Vayola | verified |
| BOOK-13 | Naskah Sunda Kuno (draft) | `naskah-sunda-kuno-teori-dan-praktik`, ITB | draft, `published_at = null`, hidden from public catalog | Dimas, Vayola | verified |
| BOOK-14 | Strategi Pemasaran Buku Digital (draft) | `strategi-pemasaran-buku-digital`, UPI | draft | Dimas | verified |
| BOOK-15 | Panduan Literasi Digital Sekolah (taken down) | `panduan-literasi-digital-sekolah`, Geger | `taken_down`, moderation target, reported | Lydia | verified |
| BOOK-16 | Cerita Rakyat Priangan (archived) | `cerita-rakyat-priangan-untuk-anak`, Kiblat | `archived`, not purchasable | Lydia, Vayola | verified |

Empty search results do not need a dedicated row: any term that matches no published title/author produces the empty state. The fulltext index on `books(title, author_name)` is available from B4.

Cover files exist under `public/assets/ikapi/covers/`. `preview_path` and `file_path` are intentionally `null`; protected e-book delivery is not implemented (see `10-development-data-validation-report.md`).

## 5. Cart scenarios

| ID | Name | Account | Records | Expected condition | PIC / UC | Status |
|---|---|---|---|---|---|---|
| CART-01 | Empty cart | Buyer C | cart row, 0 items | empty state; checkout disabled | Falih / UC-09 | verified |
| CART-02 | Single item | Buyer B | cart + `ekonomi-kerakyatan-jawa-barat` | one published book, quantity 1 | Falih | verified |
| CART-03 | Multi item | Buyer A | cart + Laskar + Bumi Parahyangan | two lines, two publishers | Falih | verified |
| CART-04 | Multi publisher | Buyer A | same two lines | publisher attribution visible per line | Falih, Ghazy | verified |
| CART-05 | Unavailable item | — | not persisted | negative test creates a taken-down line on demand | Falih | deferred by design |
| CART-06 | Cross-owner cart | Buyer B | own cart/items | Buyer A cannot read it (CartPolicy) | Falih | verified |
| CART-07 | Selected items | — | no column | not supported by approved schema | Falih | blocked by schema |

## 6. Commerce scenarios

| ID | Order / payment | Buyer | Condition | Connected records | Purpose | Status |
|---|---|---|---|---|---|---|
| COM-01 | `DEV-ORD-0001` / `DEV-PAY-0001` | Buyer A | awaiting_payment; pending payment expires +24h from first seed | 1 item (Manajemen Keuangan UMKM, UPI 49.000) | payment initiation | verified |
| COM-02 | `DEV-ORD-0002` / `DEV-PAY-0002` | Buyer A | paid 29 days ago | Laskar 45.000; entitlement; earning withdrawn; notification | invoice/history/library | verified |
| COM-03 | `DEV-ORD-0003` / `DEV-PAY-0003` | Buyer A | awaiting_payment; failed payment; order expires +2h | Antologi Puisi 38.000 | failure handling / near deadline | verified |
| COM-04 | `DEV-ORD-0004` / `DEV-PAY-0004` | Buyer A | expired order + expired payment | Filsafat 42.000 | deadline handling | verified |
| COM-05 | `DEV-ORD-0005` / `DEV-PAY-0005` | Buyer A | cancelled order + cancelled payment | Kamus Sunda 48.000 | cancellation display | verified |
| COM-06 | `DEV-ORD-0006` / `DEV-PAY-0006..0008` | Buyer A | retry: failed → expired → pending | Metodologi 56.000 | payment retry | verified |
| COM-07 | `DEV-ORD-0007` / `DEV-PAY-0009` | Buyer A | paid multi-publisher | Jejak Sejarah 42.000 (current 52.000) + Pendidikan Karakter 58.000 = 100.000; 2 entitlements; 2 reserved earnings | publisher attribution, snapshots | verified |
| COM-08 | `DEV-ORD-0008` / `DEV-PAY-0010` | Buyer B | paid, another buyer | Bumi Parahyangan 74.000; entitlement; earning reserved | ownership isolation | verified |
| COM-09 | `DEV-ORD-0009` / `DEV-PAY-0011` | Buyer A | paid | Wirausaha 62.000; entitlement; available earning | available balance | verified |
| COM-10 | `DEV-ORD-0010` / `DEV-PAY-0012` | Buyer B | paid | Laskar 45.000; entitlement; available earning | second review on the same book | verified |

All orders satisfy `total = subtotal − discount_total + service_fee` and `Σ order_items.subtotal = orders.subtotal`. `service_fee` and platform fees are **0** because D-12/D-18 are unapproved; this is an accounting placeholder, not a policy claim.

### Payment hints

- Pending deadlines are relative: `+24h` (COM-01) and `+2h` (COM-03/COM-06). They are preserved on rerun, not extended.
- `payments.gateway_status` is a synthetic normalized string; `gateway_transaction_id` is `null`.
- Only `DEV-PAY-0002` has a `payment_notifications` row. `signature_verified=false`, `processing_result='seeded'`; it is not a webhook or a real settlement.

## 7. Library scenarios

| ID | Name | Account | Records | Expected condition | Status |
|---|---|---|---|---|---|
| LIB-01 | Several owned books | Buyer A | Laskar, Jejak Sejarah, Pendidikan Karakter, Wirausaha | 4 active entitlements from paid orders | verified |
| LIB-02 | Empty library | Buyer C | none | empty state | verified |
| LIB-03 | Purchased, unread | Buyer A | Jejak Sejarah, no progress row | “belum dibaca” | verified |
| LIB-04 | In progress | Buyer A | Pendidikan Karakter 45%, position `"42"` | continue-reading | verified |
| LIB-05 | Completed | Buyer A | Laskar 100%, `completed_at` set | finished state | verified |
| LIB-06 | Bookmarks | Buyer A | Pendidikan Karakter positions `"12"` and `"58"` | 2 bookmarks | verified |
| LIB-07 | Not owned | Buyer C vs Laskar | no entitlement | `readBook` denied | verified |
| LIB-08 | Other buyer's entitlement | Buyer B | Bumi Parahyangan, Laskar | A cannot access Buyer B's records | verified |
| LIB-09 | Pending purchase, no entitlement | Buyer A | COM-01 | no library access | verified |
| LIB-10 | Revoked entitlement | — | none | D-17 unapproved; status exists, no workflow | blocked by decision |

Position values are opaque reader strings (page index), consistent with the prototype `ikapi_reader_pos_*` localStorage value; B5 defines `position` as a string.

## 8. Finance scenarios

| ID | Name | Publisher | Records | Expected condition | Status |
|---|---|---|---|---|---|
| FIN-01 | No sales | Publisher D (Geger Sunten) | 0 earnings, 0 withdrawals | empty finance | verified |
| FIN-02 | Completed withdrawal | Publisher A | WDR-05 45.000 completed, earning withdrawn, 4 histories | proof path + completed_at | verified |
| FIN-03 | Requested withdrawal | Publisher A | WDR-01 42.000 requested, earning reserved, 1 history | pending admin review | verified |
| FIN-04 | Available balance | Publisher A (45.000) and Publisher C (62.000) | available earnings only | available balance = Σ available net | verified |
| WDR-01 | New request | A | 42.000, status requested | reservation consistent, 1 history | verified |
| WDR-02 | Awaiting processing | C | 74.000, status under_review, reviewed_by admin | history requested → under_review | verified |
| WDR-03 | Approved | B | 58.000, status approved | no completed_at/proof | verified |
| WDR-04 | Rejected | C | 25.000, reason set, reviewed_by admin | no reservation held | verified |
| WDR-05 | Completed | A | 45.000, proof path, completed_at | earning withdrawn | verified |
| WDR-06 | Other publisher | A/B/C | distinct rows | cross-publisher policy denial | verified |
| WDR-07 | No withdrawal history | D | none | empty state | verified |

Platform fee is **not** seeded as a percentage. `platform_fee_amount = 0` and `net = gross` for every earning, matching the schema default while D-12 remains unapproved.

## 9. Reviews and moderation

| ID | Name | Account | Target | Condition | Status |
|---|---|---|---|---|---|
| REV-01 | Replied review | Buyer A | Laskar, rating 5, published 28d | reply from Kiblat (book owner) | verified |
| REV-02 | Second review on same book | Buyer B | Laskar, rating 4, published 18d | average 4.5 from 2 visible reviews | verified |
| REV-03 | No reply | Buyer A | Pendidikan Karakter, rating 4, published 8d | unanswered | verified |
| REV-04 | Hidden review | Buyer B | Bumi Parahyangan, rating 3, hidden | excluded from public visibility/rating | verified |
| REV-05 | Recent review | Buyer A | Wirausaha, rating 5, published 2d | public | verified |
| MOD-01 | Pending book report | Buyer B | taken-down book | status pending, in admin queue | verified |
| MOD-02 | Handled review report | Buyer A | REV-04 | status actioned, handled_by admin, handled_at | verified |
| MOD-03 | Book moderation state | — | BOOK-15 | `taken_down` hides it from catalog | verified |

Every review belongs to a buyer with an active entitlement and a paid order item. Ratings are never hardcoded aggregates.

## 10. Agenda and news

| ID | Name | Condition | PIC / UC | Status |
|---|---|---|---|---|
| AGD-01 | Lokakarya Filologi Populer | published, starts +14d, ends +3h | Lydia, Aprila | verified |
| AGD-02 | Bedah Buku Pendidikan Karakter | published, ongoing (−1d … +1d) | Lydia, Aprila | verified |
| AGD-03 | Sarasehan Editor & Penulis | published, past (−30d) | Lydia, Aprila | verified |
| AGD-04 | Pelatihan Penerbitan Digital | draft, starts +30d | Lydia | verified |
| AGD-05 | Festival Literasi Daerah 2026 | archived, past | Lydia | verified |
| NEWS-01 | Transformasi Digital Buku Klasik Sunda | published 2d ago, cover available | Lydia, Aprila | verified |
| NEWS-02 | Wawancara Penulis | published 9d ago | Lydia, Aprila | verified |
| NEWS-03 | Gerakan Literasi Sekolah | published 20d ago | Lydia, Aprila | verified |
| NEWS-04 | Draf Laporan Tahunan | draft, no published_at | Lydia | verified |

All events satisfy `ends_at >= starts_at`; all published news have `published_at` and an admin author.

## 11. Audit trail

| ID | Action | Target | Status |
|---|---|---|---|
| AUD-01 | `publisher.approved` | Publisher A profile | verified |
| AUD-02 | `publisher.rejected` | Rejected publisher profile | verified |
| AUD-03 | `withdrawal.completed` | WDR-05 | verified |
| AUD-04 | `withdrawal.approved` | WDR-03 | verified |
| AUD-05 | `book.taken_down` | BOOK-15 | verified |
| AUD-06 | `review.hidden` | REV-04 | verified |
| AUD-07 | `content_report.handled` | MOD-02 | verified |

## 12. Not available

| Scenario | Limitation |
|---|---|
| Community, topics, replies, membership | No approved schema (B2 D-29) |
| Viewing history | Deferred (B2 D-30) |
| Event registration | Deferred (B2 D-31) |
| Reading preferences / onboarding persistence | No table (B1 G-09) |
| Refund / revoked entitlement | D-17 unapproved |
| Cart selection | No schema column |
| Real payment success, Snap token, webhook | Explicitly out of B8 scope |
