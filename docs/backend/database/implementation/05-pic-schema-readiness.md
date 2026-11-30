# B4 / 05 — PIC Schema Readiness

Schema tersedia dan **verified on MySQL lokal**. Kolom status dibedakan: schema ada → runtime verified → model belum → seed belum → business logic belum.

| PIC | Required tables | Implemented | Missing/deferred | Schema readiness |
|---|---|---|---|---|
| **Fadli** — identity/auth, buyer account | `users` (+role,status), `buyer_profiles`, `password_reset_tokens`, `sessions` | Semua | `reading_preferences*` (provisional G-09) | **Schema available & runtime verified**; model/seed/auth belum (B5/B6/B8) |
| **Ghazy** — checkout, order, payment | `carts`, `cart_items`, `orders`, `order_items`, `payments`, `payment_notifications`, `books`/`publisher_profiles` (baca), `book_entitlements`, `publisher_earnings` | Semua | Kolom idempotency checkout (CP-01, requires approval) | Schema ready; C-09 memakai session key sementara |
| **Falih** — cart, review, reader | `carts`, `cart_items`, `reviews`, `reading_progress`, `bookmarks`, `book_entitlements` (baca), `books` (baca) | Semua | 4 dimensi rating (D-11, requires approval) | Schema ready (rating 1 dimensi) |
| **Dimas** — publisher, books, finance | `publisher_profiles`, `publisher_bank_accounts`, `books`, `order_items` (baca), `publisher_earnings`, `withdrawals`, `review_replies` | Semua | Nilai fee/minimum (D-12/D-13) — nilai, bukan schema | Ready |
| **Devina** — invoice, library, admin user, approval | `publisher_profiles`, `publisher_verifications`, `book_entitlements`, `orders`/`order_items` (baca), `admin_audit_logs`, `users` | Semua | Invoice = derived (tanpa tabel) sesuai D-08 | Ready |
| **Lydia** — moderation, withdrawal, content | `categories`, `books`, `content_reports`, `reviews`, `withdrawals`, `withdrawal_status_histories`, `events`, `news_articles`, `publisher_earnings` (baca) | Semua | Komunitas (G-01, blocked); bukti transfer actor (D-14) | Ready untuk moderasi/pencairan/konten |
| **Vayola** — catalog | `books`, `categories`, `book_categories`, `publisher_profiles` | Semua | `book_view_histories` (deferred G-05) | Ready |
| **Aprila** — history, library search, content, incoming orders | `orders`, `order_items`, `book_entitlements`, `reading_progress` (baca), `publisher_earnings` (baca), `withdrawals` (baca), `events`, `news_articles` | Semua | — | Ready (read-only) |
| **Komunitas (unassigned)** | `communities`, `community_members`, `community_topics`, `community_replies` | **Tidak dibuat** | Blocked G-01 | **Not ready — blocked** |

---

## Matriks ringkas

| Lapisan | Status |
|---|---|
| Schema tersedia | ✅ 25/25 tabel final |
| Runtime verified (MySQL) | ✅ fresh, upgrade, rollback, constraint tests |
| Eloquent models | ❌ B5 |
| Enum PHP | ❌ B5 |
| Seeder/factory/akun dev | ❌ B8 |
| Auth & authorization | ❌ B6/B7 |
| Business logic fitur | ❌ PIC |

Tidak ada PIC yang bisa memulai **feature development penuh** hanya dengan B4; yang siap adalah implementasi model (B5) dan seterusnya.

---

## Dependency yang perlu diketahui PIC

1. Semua tabel uang memakai integer rupiah; jangan mengubah ke float.
2. `orders`/`payments` status adalah string + enum B5; jangan menambah status di luar B2 `07`.
3. `publisher_earnings` memiliki CHECK `net = gross − fee`; seeder/fitur wajib menghitung sesuai.
4. `book_entitlements` unik `(user_id, book_id)`; grant harus idempoten.
5. Rekening/bukti transfer tersimpan sebagai string; enkripsi dilakukan di cast model (B5), bukan di schema.
6. Deferred: komunitas & riwayat dilihat — jangan membuat tabel sendiri; ajukan change proposal.