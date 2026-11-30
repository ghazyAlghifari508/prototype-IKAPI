# B2 / 11 — PIC Data Readiness

Design-only. Menunjukkan tabel & skenario seed yang dibutuhkan tiap PIC agar bisa mulai **tanpa menunggu** business logic PIC lain. Implementasi seeder = B8.

---

## 1. Matriks per PIC

| PIC | Required tables | Required relations | Required seeded scenarios | Blocking schema decisions |
|---|---|---|---|---|
| **Fadli** (UC-01,02,03,26,28,29) | `users`, `buyer_profiles`, `reading_preferences`, `reading_preference_categories`, `publisher_profiles`, `publisher_verifications` | user 1:1 buyer profile; user 1:1 publisher profile; publisher 1:N verifications | Buyer aktif & terverifikasi; buyer `inactive`; email belum terverifikasi; publisher `pending`/`approved`/`rejected` dengan alasan; preferensi bacaan terisi | D-01 (role), D-15 (efek status), D-20 (alamat), G-09 (preferensi tanpa PIC) |
| **Ghazy** (UC-11..16) | `carts`, `cart_items`, `orders`, `order_items`, `payments`, `payment_notifications`, `books`, `publisher_profiles`, `book_entitlements`, `publisher_earnings` | cart 1:N items → books; order 1:N items (publisher per item); order 1:N payments; payment 1:N notifications | Cart terisi 1–3 buku; order tiap status (`awaiting_payment`, `paid`, `expired`, `cancelled`); payment `pending`, `failed`→retry, `paid`; notifikasi sukses & duplikat; order multi-penerbit | D-06 (attempts), D-12 (fee), D-18 (kapan earning available) |
| **Falih** (UC-07,09,10,18,19,20) | `cart_items`, `books`, `book_entitlements`, `reviews`, `review_replies` (baca), `reading_progress`, `bookmarks`, `categories` | cart→book; entitlement user+book; review user+book; progress/bookmark user+book | Katalog dengan kategori; buku yang dimiliki (entitlement aktif); buku tanpa akses (untuk uji penolakan); ulasan published/hidden; progress & 2 bookmark | D-16 (satu ulasan), D-11 (bentuk rating), D-22 (qty), D-33 (satu balasan) |
| **Dimas** (UC-30,31,32,33,35,36,38) | `publisher_profiles`, `publisher_bank_accounts`, `books`, `order_items` (baca), `publisher_earnings`, `withdrawals`, `review_replies`, `reviews` (baca) | publisher 1:N books; publisher 1:N earnings; earning 1:1 order_item; publisher 1:N withdrawals | Penerbit `approved` + rekening; 5–10 buku berbagai status; order items lunas lintas penerbit; earnings `pending`/`available`; pencairan `requested`/`completed`; ulasan belum dibalas | D-12 (fee), D-13 (minimum), D-18 (available), D-14 (bukti) |
| **Devina** (UC-22,23,39,40,41) | `publisher_profiles`, `publisher_verifications`, `users`, `book_entitlements`, `orders`/`order_items` (baca), `payments` (baca), `withdrawals` (baca) | publisher approval; entitlement ← order_item; order ← buyer | Order lunas dengan entitlement; order pending tanpa entitlement; pengajuan penerbit `pending` dan `rejected`; akun pembeli `inactive` | D-03 (approval+history), D-14, D-17 (revocation), D-15 |
| **Lydia** (UC-42,43,44,45,46) | `categories`, `books` (moderasi), `content_reports`, `withdrawals`, `withdrawal_status_histories`, `publisher_earnings` (baca), `events`, `news_articles`, `communities`/topik (moderasi, provisional) | book→category; report polymorphic; withdrawal→history; earning→withdrawal | Buku `published`/`taken_down`; laporan `pending` (review, book, topic); pencairan `under_review`/`approved`/`rejected`; event & artikel draft/published | G-01 (komunitas), D-13, D-14, D-19 (polymorphic) |
| **Vayola** (UC-04,05,06,08,21,27) | `books`, `categories`, `book_categories`, `publisher_profiles` (baca) | book N:M category; book→publisher | 27 buku (12 di katalog) dengan kategori & penerbit; beberapa `draft`/`taken_down` untuk uji filter; preview path | D-05 (many-to-many), D-30 (riwayat dilihat deferred) |
| **Aprila** (UC-17,24,25,33,34,37) | `orders`/`order_items` (baca), `book_entitlements` (baca), `reading_progress` (baca), `publisher_earnings` (baca), `withdrawals` (baca), `events`/`news_articles` (baca), `books` (baca) | order→items; entitlement→book; withdrawal→publisher | Riwayat order 4 status; perpustakaan 3 buku; pesanan masuk 2 penerbit; pencairan `process`/`selesai`/`ditolak`; event & artikel published | Tidak ada yang memblokir; bergantung pada seed Ghazy/Dimas/Lydia |

---

## 2. Prinsip independensi

| PIC | Bisa mulai tanpa menunggu | Bergantung pada seed, bukan implementasi |
|---|---|---|
| Devina | Perpustakaan & invoice dari order `paid` seed | Tidak perlu Midtrans aktif |
| Ghazy | Checkout dari cart seed | Tidak perlu CRUD keranjang selesai (Falih) |
| Vayola | Katalog dari buku seed | Tidak perlu fitur kelola buku selesai (Dimas) |
| Dimas & Lydia | Alur pencairan dari earnings & withdrawal seed | Tidak perlu pembayaran nyata |
| Falih | Reader & ulasan dari entitlement seed | Tidak perlu fulfillment nyata |
| Aprila | Riwayat & status dari data seed | Tidak perlu semua fitur PIC lain |
| Fadli | Auth & profil dari akun seed | Tidak perlu transaksi |

Aturan seed: **mengikuti invariant yang sama** dengan data aplikasi (mis. earning hanya untuk order `paid`; entitlement hanya untuk order lunas). Tidak ada schema testing terpisah.

---

## 3. Kebutuhan skenario minimal (untuk B8)

| Domain | Skenario wajib |
|---|---|
| Identity | 1 admin, 3 buyer (aktif/verifikasi/inactive), 3 publisher (pending/approved/rejected) |
| Catalog | ≥ 12 buku published lintas 4 kategori & 4 penerbit; 2 draft; 1 taken_down |
| Cart | 2 cart terisi (1 kosong) |
| Order | 4 order (awaiting_payment, paid, cancelled, expired); 1 paid multi-penerbit |
| Payment | 1 pending, 1 paid + notifikasi, 1 failed → retry, 1 expired |
| Library | 3 entitlement, 1 buku tanpa entitlement, progress + 2 bookmark |
| Review | 2 ulasan (1 dibalas), 1 hidden |
| Finance | earnings untuk semua item paid; 1 withdrawal requested, 1 completed, 1 rejected |
| Moderation | 3 content_reports (book/review/topic) |
| Content | 3 event, 3 artikel (campuran draft/published) |
| Community | 3 komunitas, 2 membership, 6 topik, 8 balasan, 2 laporan (provisional) |

---

## 4. Ketergantungan yang tidak bisa dihilangkan

- Ghazy tetap butuh `cart_items` seed sebelum Falih menyelesaikan CRUD cart — tetapi seed disediakan B8, bukan menunggu Falih.
- Devina butuh `book_entitlements` yang hanya sah bila ada order `paid` — seed membuat keduanya konsisten.
- Lydia butuh `withdrawals` yang hanya sah bila ada earnings `available` — seed mengikuti invariant I-11/I-12.
- Tidak ada PIC yang butuh Midtrans aktif untuk mulai.

---

## 5. Blocker schema per PIC

| PIC | Tidak bisa final tanpa | Dampak bila dipaksakan |
|---|---|---|
| Fadli | D-01, D-15 | Struktur role/status salah → refactor auth |
| Ghazy | D-06 (sudah diputuskan desain), D-12 | Nilai fee kosong (aman), bukan struktur |
| Falih | D-11, D-16 | Bentuk ulasan berubah → migrasi kolom |
| Dimas | D-12, D-13, D-18 | Validasi saldo salah |
| Devina | D-03, D-14, D-17 | Alur approval/revocation tidak konsisten |
| Lydia | G-01, D-13, D-14 | Domain komunitas tanpa owner |
| Vayola | D-05 (proposed) | Filter kategori tidak akurat |
| Aprila | — | Hanya menunggu seed |

Semua tabel inti (identity, catalog, cart, order, payment, entitlement, earnings) sudah **cukup final** untuk sketelon migration B4; yang tersisa adalah nilai/keputusan bisnis dan tabel provisional.