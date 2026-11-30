# B2 / 05 — Relationships & Constraints

Design-only. Kolom lengkap di `04-data-dictionary.md`. Cardinality ditulis dari sisi induk.

Kebijakan delete (B2 §22): **RESTRICT** untuk data master/histori/keuangan; **CASCADE** hanya untuk data anak yang tidak bermakna tanpa induk (keranjang, pivot preferensi, histori status, balasan ulasan, konten komunitas). Tidak ada cascade global.

---

## 1. Foreign key matrix (52 FK)

| # | Source table.column | Target | Cardinality | Nullable | On update | On delete | Rationale |
|---|---|---|---|---|---|---|---|
| 1 | `buyer_profiles.user_id` | `users.id` | 1 : 1 | no | RESTRICT | CASCADE | Profil tidak bermakna tanpa akun |
| 2 | `reading_preferences.user_id` | `users.id` | 1 : 1 | no | RESTRICT | CASCADE | Preferensi personal |
| 3 | `reading_preference_categories.reading_preference_id` | `reading_preferences.id` | 1 : N | no | RESTRICT | CASCADE | Pivot milik preferensi |
| 4 | `reading_preference_categories.category_id` | `categories.id` | 1 : N | no | RESTRICT | RESTRICT | Kategori master |
| 5 | `publisher_profiles.user_id` | `users.id` | 1 : 1 | no | RESTRICT | RESTRICT | Buku & histori bergantung padanya |
| 6 | `publisher_verifications.publisher_profile_id` | `publisher_profiles.id` | 1 : N | no | RESTRICT | CASCADE | Histori milik penerbit |
| 7 | `publisher_verifications.reviewed_by_user_id` | `users.id` | 1 : N | no | RESTRICT | RESTRICT | Jejak admin tidak boleh hilang |
| 8 | `publisher_bank_accounts.publisher_profile_id` | `publisher_profiles.id` | 1 : N | no | RESTRICT | RESTRICT | Rekening historis (dipakai snapshot pencairan) |
| 9 | `books.publisher_profile_id` | `publisher_profiles.id` | 1 : N | no | RESTRICT | RESTRICT | Buku & histori transaksi |
| 10 | `book_categories.book_id` | `books.id` | 1 : N | no | RESTRICT | CASCADE | Pivot milik buku |
| 11 | `book_categories.category_id` | `categories.id` | 1 : N | no | RESTRICT | RESTRICT | Kategori master |
| 12 | `carts.user_id` | `users.id` | 1 : 1 | no | RESTRICT | CASCADE | Keranjang sementara |
| 13 | `cart_items.cart_id` | `carts.id` | 1 : N | no | RESTRICT | CASCADE | Item milik keranjang |
| 14 | `cart_items.book_id` | `books.id` | 1 : N | no | RESTRICT | RESTRICT | Buku master |
| 15 | `orders.buyer_user_id` | `users.id` | 1 : N | no | RESTRICT | RESTRICT | Histori transaksi wajib bertahan |
| 16 | `order_items.order_id` | `orders.id` | 1 : N | no | RESTRICT | RESTRICT | Order tidak pernah dihapus |
| 17 | `order_items.book_id` | `books.id` | 1 : N | no | RESTRICT | RESTRICT | Snapshot tetap dapat ditelusuri |
| 18 | `order_items.publisher_profile_id` | `publisher_profiles.id` | 1 : N | no | RESTRICT | RESTRICT | Atribusi pendapatan |
| 19 | `payments.order_id` | `orders.id` | 1 : N (attempts) | no | RESTRICT | RESTRICT | Retry = baris baru (D-06) |
| 20 | `payment_notifications.payment_id` | `payments.id` | 1 : N | yes | RESTRICT | RESTRICT | Notifikasi bisa datang sebelum payment dipetakan |
| 21 | `book_entitlements.user_id` | `users.id` | 1 : N | no | RESTRICT | RESTRICT | Hak baca adalah bukti legal |
| 22 | `book_entitlements.book_id` | `books.id` | 1 : N | no | RESTRICT | RESTRICT | — |
| 23 | `book_entitlements.order_item_id` | `order_items.id` | 1 : N | yes | RESTRICT | RESTRICT | Sumber pembelian; NULL hanya untuk grant manual (keputusan B7) |
| 24 | `reading_progress.user_id` | `users.id` | 1 : N | no | RESTRICT | CASCADE | State personal |
| 25 | `reading_progress.book_id` | `books.id` | 1 : N | no | RESTRICT | CASCADE | — |
| 26 | `bookmarks.user_id` | `users.id` | 1 : N | no | RESTRICT | CASCADE | State personal |
| 27 | `bookmarks.book_id` | `books.id` | 1 : N | no | RESTRICT | CASCADE | — |
| 28 | `reviews.user_id` | `users.id` | 1 : N | no | RESTRICT | RESTRICT | Konten publik & moderasi |
| 29 | `reviews.book_id` | `books.id` | 1 : N | no | RESTRICT | RESTRICT | — |
| 30 | `reviews.order_item_id` | `order_items.id` | 1 : N | yes | RESTRICT | RESTRICT | Bukti pembelian (UC-20) |
| 31 | `review_replies.review_id` | `reviews.id` | 1 : 1 | no | RESTRICT | CASCADE | Balasan tanpa ulasan tidak bermakna |
| 32 | `review_replies.publisher_profile_id` | `publisher_profiles.id` | 1 : N | no | RESTRICT | RESTRICT | Identitas pemberi balasan |
| 33 | `content_reports.reporter_user_id` | `users.id` | 1 : N | no | RESTRICT | RESTRICT | Audit pelapor |
| 34 | `content_reports.handled_by_user_id` | `users.id` | 1 : N | yes | RESTRICT | RESTRICT | Audit moderator |
| 35 | `admin_audit_logs.actor_user_id` | `users.id` | 1 : N | no | RESTRICT | RESTRICT | Jejak admin wajib bertahan |
| 36 | `publisher_earnings.publisher_profile_id` | `publisher_profiles.id` | 1 : N | no | RESTRICT | RESTRICT | Catatan keuangan |
| 37 | `publisher_earnings.order_item_id` | `order_items.id` | 1 : 1 | no | RESTRICT | RESTRICT | Satu earning per item (UQ) |
| 38 | `publisher_earnings.withdrawal_id` | `withdrawals.id` | 1 : N | yes | RESTRICT | RESTRICT | Dana direservasi oleh pencairan |
| 39 | `withdrawals.publisher_profile_id` | `publisher_profiles.id` | 1 : N | no | RESTRICT | RESTRICT | Histori pencairan |
| 40 | `withdrawals.reviewed_by_user_id` | `users.id` | 1 : N | yes | RESTRICT | RESTRICT | Audit peninjau |
| 41 | `withdrawal_status_histories.withdrawal_id` | `withdrawals.id` | 1 : N | no | RESTRICT | CASCADE | Histori milik pencairan |
| 42 | `withdrawal_status_histories.actor_user_id` | `users.id` | 1 : N | yes | RESTRICT | RESTRICT | Audit pelaku |
| 43 | `events.created_by_user_id` | `users.id` | 1 : N | yes | RESTRICT | RESTRICT | Audit konten |
| 44 | `news_articles.author_user_id` | `users.id` | 1 : N | yes | RESTRICT | RESTRICT | Audit konten |
| 45 | `communities.created_by_user_id` | `users.id` | 1 : N | yes | RESTRICT | RESTRICT | Audit konten |
| 46 | `community_members.community_id` | `communities.id` | 1 : N | no | RESTRICT | CASCADE | Keanggotaan milik komunitas |
| 47 | `community_members.user_id` | `users.id` | 1 : N | no | RESTRICT | CASCADE | — |
| 48 | `community_topics.community_id` | `communities.id` | 1 : N | no | RESTRICT | CASCADE | Topik milik komunitas |
| 49 | `community_topics.author_user_id` | `users.id` | 1 : N | no | RESTRICT | RESTRICT | Atribusi penulis |
| 50 | `community_replies.topic_id` | `community_topics.id` | 1 : N | no | RESTRICT | CASCADE | Balasan milik topik |
| 51 | `community_replies.author_user_id` | `users.id` | 1 : N | no | RESTRICT | RESTRICT | Atribusi penulis |
| 52 | `community_replies.parent_reply_id` | `community_replies.id` | 1 : N (self) | yes | RESTRICT | RESTRICT | Nested reply |

**Tidak ada FK ke `content_reports.target_id`** — polymorphic; validasi di aplikasi (dokumentasi eksplisit, bukan kelalaian).

---

## 2. Unique constraints (25)

| Table | Columns | Business meaning |
|---|---|---|
| `users` | `email` | Satu akun per email (UC-01) |
| `buyer_profiles` | `user_id` | Profil tunggal per akun |
| `reading_preferences` | `user_id` | Preferensi tunggal |
| `reading_preference_categories` | (`reading_preference_id`,`category_id`) | Tanpa duplikat |
| `publisher_profiles` | `user_id` | Satu profil penerbit per akun |
| `publisher_profiles` | `slug` | URL unik |
| `categories` | `name`, `slug` | Taksonomi unik |
| `books` | `slug` | URL unik (UC-06) |
| `book_categories` | (`book_id`,`category_id`) | Tanpa duplikat relasi |
| `carts` | `user_id` | Satu cart per user |
| `cart_items` | (`cart_id`,`book_id`) | Satu baris per buku |
| `orders` | `reference` | Nomor pesanan unik (invariant I-01) |
| `order_items` | (`order_id`,`book_id`) | Satu baris per buku per order |
| `payments` | `merchant_reference` | Referensi transaksi unik (I-04) |
| `payment_notifications` | `payload_hash` | Idempotency callback (I-05) |
| `book_entitlements` | (`user_id`,`book_id`) | Satu entitlement per buku (D-07) |
| `reading_progress` | (`user_id`,`book_id`) | Satu progres |
| `bookmarks` | (`user_id`,`book_id`,`position`) | Cegah duplikat (UC-19) |
| `reviews` | (`user_id`,`book_id`) | Satu ulasan (D-16) |
| `review_replies` | `review_id` | Satu balasan (D-33) |
| `publisher_earnings` | `order_item_id` | Satu earning per item (D-09) |
| `events` | `slug` | URL unik |
| `news_articles` | `slug` | URL unik |
| `communities` | `slug` | URL unik |
| `community_members` | (`community_id`,`user_id`) | Satu keanggotaan |

---

## 3. CHECK constraints (diusulkan; diterapkan di B4)

| Table | Expression | Alasan |
|---|---|---|
| `reviews` | `rating BETWEEN 1 AND 5` | Rentang rating (UC-20) |
| `books` | `discount_percent BETWEEN 0 AND 100` | Diskon persen |
| `reading_progress` | `progress_percent BETWEEN 0 AND 100` | Persentase |
| `events` | `ends_at IS NULL OR ends_at >= starts_at` | Jadwal valid |
| `order_items` | `quantity >= 1` | Minimal satu lisensi |
| `payments` | `amount > 0` | Nominal positif |

MySQL 8 menegakkan CHECK; tetap diduplikasi validasi aplikasi (pesan user-friendly).

---

## 4. Cardinality ringkas

```text
users 1─1 buyer_profiles
users 1─1 publisher_profiles 1─N books 1─N order_items
users 1─1 reading_preferences N─N categories
users 1─1 carts 1─N cart_items N─1 books
users 1─N orders 1─N order_items N─1 books, N─1 publisher_profiles
orders 1─N payments 1─N payment_notifications
users 1─N book_entitlements N─1 books ; 1─N reading_progress ; 1─N bookmarks
users 1─N reviews N─1 books ; reviews 1─1 review_replies
publisher_profiles 1─N publisher_earnings N─1 order_items
publisher_profiles 1─N withdrawals 1─N withdrawal_status_histories
publisher_profiles 1─N publisher_bank_accounts
users 1─N content_reports ; 1─N admin_audit_logs
communities 1─N community_members / community_topics 1─N community_replies (self)
```

---

## 5. Delete/retention policy

| Kategori | Contoh | Perilaku |
|---|---|---|
| Master & histori | users, publisher_profiles, books, orders, order_items, payments, entitlements, earnings, withdrawals | **Tidak dihapus.** Penghentian via status (`archived`, `taken_down`, `revoked`) |
| Konten | reviews, community topics/replies | Dihapus hanya via moderasi (`status=removed`), baris dipertahankan |
| Sementara | carts, cart_items | CASCADE saat cart/user dihapus |
| Turunan personal | reading_progress, bookmarks, reading_preferences | CASCADE |
| Audit | admin_audit_logs, withdrawal_status_histories, payment_notifications | Tidak dihapus (retention policy terbuka) |

**Risiko yang dicegah:** hapus penerbit → hapus buku → hapus order → hapus histori finansial. Semua rantai tersebut diblokir oleh RESTRICT (FK #9, #17, #18, #36–#40).

---

## 6. Circular dependencies

Tidak ada siklus FK antar-tabel berbeda. Satu-satunya relasi diri adalah `community_replies.parent_reply_id` (aman karena nullable dan ditambahkan setelah tabel dibuat). `publisher_earnings.withdrawal_id ↔ withdrawals` bukan siklus (arah satu: earning → withdrawal).

---

## 7. Invariant yang tidak bisa dijaga FK

| Invariant | Tabel | Alasan | Penanganan |
|---|---|---|---|
| I-07 `order_items.publisher_profile_id` = pemilik `books.publisher_profile_id` | order_items ↔ books | FK tidak bisa menyalin kolom | Validasi saat checkout (B3) + snapshot |
| I-08 `orders.total = subtotal − discount + fee` | orders | Perhitungan lintas baris | Transaksi aplikasi saat checkout |
| I-09 `sum(order_items.subtotal) = orders.subtotal` | orders/order_items | Agregat | Transaksi aplikasi |
| I-10 `publisher_earnings.net = gross − fee` | earnings | Aritmetika | Observer/service B5 |
| I-11 Earnings hanya untuk order `paid` | earnings ↔ orders | Lintas tabel | Fulfillment transaction B3 |
| I-12 Saldo pencairan ≤ available earnings | withdrawals ↔ earnings | Agregat + konkurensi | Row lock/validasi B3 |
| I-13 `community_replies.parent_reply_id` satu topik | replies | Self-FK | Validasi aplikasi (D-24) |
| I-14 Ulasan hanya setelah entitlement aktif | reviews ↔ entitlements | Lintas tabel | Policy B7 |
| I-15 Bukti transfer hanya bila status `completed` | withdrawals | Field opsional | Validasi B3 |

Daftar lengkap + test plan: `07-state-machines-and-invariants.md`.