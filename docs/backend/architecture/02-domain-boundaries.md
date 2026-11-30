# B3 / 02 — Domain Boundaries

12 domain bisnis. Portal (buyer/publisher/admin) adalah **area akses**, bukan domain terpisah — ketiganya memakai entitas yang sama (B2 §7.1).

---

## 1. Matriks domain

| # | Domain | Owned entities (B2) | Owner PIC | Public capabilities | Dependencies | Internal responsibilities |
|---|---|---|---|---|---|---|
| D1 | Identity & Access | `users` (role, status), `sessions`, `password_reset_tokens` | Fadli (Devina untuk status admin) | C-01 CurrentIdentity, C-24 AccountStatusPropagation | — | registrasi, login/logout, reset, verifikasi, status akun, guard/middleware, policy dasar |
| D2 | Buyer Account | `buyer_profiles`, `reading_preferences`, `reading_preference_categories` | Fadli | C-02 BuyerProfile | D1 | profil, avatar, preferensi bacaan (provisional) |
| D3 | Publisher Management | `publisher_profiles`, `publisher_verifications`, `publisher_bank_accounts` | Dimas (data), Devina (approval) | C-03 PublisherProfileAndApproval | D1 | profil penerbit, verifikasi, rekening, histori keputusan |
| D4 | Catalog | `categories`, `books`, `book_categories` | Dimas (tulis buku miliknya), Vayola (baca publik), Lydia (moderasi) | C-04 CatalogQuery, C-05 PublisherBookManagement, C-06 CatalogModeration | D1, D3 | CRUD buku, status terbit, kategori, aset (cover/preview/file), moderasi |
| D5 | Cart | `carts`, `cart_items` | Falih | C-07 CartOperations, C-08 PurchasableCartQuery | D1, D4 | add/remove/list cart, konsistensi item |
| D6 | Orders & Checkout | `orders`, `order_items` | Ghazy | C-09 CreateOrderFromCart, C-15 OrderHistoryQuery | D1, D4, D5, D7 | validasi cart, harga server, snapshot, referensi order, expire/cancel |
| D7 | Payment | `payments`, `payment_notifications` | Ghazy | C-10 PaymentInitiation, C-11 PaymentNotificationVerification, C-12 FinalizeVerifiedPayment | D6, eksternal gateway | attempt, verifikasi, idempotency, rekonsiliasi |
| D8 | Library & Reader | `book_entitlements`, `reading_progress`, `bookmarks` | Devina (entitlement), Falih (reader) | C-13 EntitlementAccess, C-14 ReadingState | D6, D7, D4 | grant entitlement, cek akses, aset terlindungi, progres & bookmark |
| D9 | Reviews & Moderation | `reviews`, `review_replies`, `content_reports`, `admin_audit_logs` | Falih (ulasan), Dimas (balasan), Lydia (moderasi) | C-19 ReviewOperations, C-20 ReviewReplyOperations, C-21 ContentModeration, C-25 AdminAuditTrail | D1, D4, D8 | ulasan, balasan, laporan, moderasi, audit |
| D10 | Publisher Finance | `publisher_earnings`, `withdrawals`, `withdrawal_status_histories` | Dimas (pengajuan), Lydia (proses) | C-17 PublisherSalesQuery, C-18 WithdrawalWorkflow | D6, D7, D3 | earning per item, saldo turunan, reservasi, state machine pencairan |
| D11 | Literacy Content | `events`, `news_articles` | Lydia | C-22 LiteracyContentQuery | D1 (author) | CRUD event/artikel, publikasi |
| D12 | Community (**provisional**) | `communities`, `community_members`, `community_topics`, `community_replies` | **unassigned** | C-23 CommunityCapability (provisional) | D1, D9 | direktori, membership, topik, balasan nested, laporan |

---

## 2. Dependency graph (arah panah = consumer → provider)

```mermaid
flowchart TD
  D1["D1 Identity"] --> D2["D2 Buyer Account"]
  D1 --> D3["D3 Publisher"]
  D1 --> D9["D9 Reviews"]
  D1 --> D10["D10 Finance"]
  D3 --> D4["D4 Catalog"]
  D4 --> D5["D5 Cart"]
  D5 --> D6["D6 Orders"]
  D6 --> D7["D7 Payment"]
  D7 --> D8["D8 Library"]
  D4 --> D9
  D8 --> D9
  D6 --> D10
  D7 --> D10
  D1 --> D11["D11 Content"]
  D1 --> D12["D12 Community (provisional)"]
  D9 --> D12
```

**Dependency direction rule:** consumer hanya boleh memakai capability publik domain provider (contract). Contoh: D6 (orders) mengambil harga via C-04, bukan query `books` langsung; D8 tidak menghitung akses dari URL/localStorage.

Tidak ada siklus: D7 memanggil C-13 (D8) dan C-17 (D10) saat finalisasi; D8/D10 **tidak** memanggil D7. Coordinator finalisasi ada di D7 (lihat C-12).

---

## 3. Tanggung jawab per domain (ringkas)

| Domain | Read | Write | Invariant utama | Status |
|---|---|---|---|---|
| D1 | user, role, status | akun, sesi | kredensial server-side; status aktif | Final (D-01 provisional) |
| D2 | profil milik sendiri | profil milik sendiri | 1:1 dengan akun | Final (G-09 provisional) |
| D3 | profil penerbit (publik terbatas) | data penerbit, keputusan admin | approval terpisah dari status akun | Final (D-03) |
| D4 | buku terbit (publik), semua (admin) | buku milik penerbit, moderasi | status terbit & snapshot histori | Final |
| D5 | cart milik buyer | cart milik buyer | satu cart/user, unik per buku | Final |
| D6 | order milik buyer, item per penerbit | pembuatan order | harga server-side, snapshot | Final |
| D7 | payment/notification | attempt, status | verifikasi server, idempotent | Final (field gateway provisional) |
| D8 | entitlement milik user | grant/revoke (sistem/admin), progres | akses = entitlement aktif | Final |
| D9 | ulasan published, laporan | ulasan/balasan self, moderasi admin | 1 ulasan/user/buku, render escaped | Final (rating shape D-11) |
| D10 | earning/withdrawal milik penerbit | earning (sistem), pencairan | earning 1:1 item, saldo = agregasi | Final (fee D-12) |
| D11 | event/artikel published | konten admin | draft→published/archived | Final |
| D12 | komunitas/topik/balasan | sesuai peran | parent reply satu topik (aplikasi) | **Provisional/blocked** |

---

## 4. Portal vs domain

| Area akses | Domain yang dipakai | Middleware (B7) |
|---|---|---|
| Publik | D4 baca, D11 baca, D12 baca | `web` |
| Buyer | D1, D2, D5, D6, D7, D8, D9 | `auth`, `active` |
| Publisher | D1, D3, D4 (miliknya), D9 balas, D10 | `auth`, `active`, `role:publisher`, `publisher.approved` |
| Admin | D1 (status), D3, D4 moderasi, D9 moderasi, D10 proses, D11 | `auth`, `active`, `role:admin` |

Tidak ada tabel terpisah per portal (B1 `10`, B2 `03`).

---

## 5. Domain yang belum menjadi bagian fondasi

| Domain | Alasan | Dampak kontrak |
|---|---|---|
| Community (D12) | Tidak ada PIC (B1 G-01) | C-23 berstatus provisional; implementasi ditahan |
| Reading preferences (dalam D2) | Tanpa UC/PIC (G-09) | C-02 bagian preferensi provisional |
| Notifikasi email | Tanpa PIC (G-11) | Tidak ada contract; B6 memutuskan |

Tidak ada domain lain yang belum terpetakan; fitur di luar 46 UC sudah dicatat di B1 `12`.