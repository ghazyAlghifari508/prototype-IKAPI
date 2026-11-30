# B7 / 06 — Resource Ownership & Entitlements

---

## 1. Inventaris ownership

| Resource | Pemilik kanonik | Admin | Publisher | Query scoping wajib |
|---|---|---|---|---|
| User/akun | `users.id` | lihat + status (bukan role) | — | self |
| BuyerProfile | `user_id` | — | — | self |
| Cart/CartItem | `carts.user_id` | — | — | `cart` milik user |
| Order | `orders.buyer_user_id` | baca | hanya item miliknya | `Order::forBuyer()` |
| OrderItem | via order + `publisher_profile_id` | baca | item sendiri | `where order_id` + policy |
| Payment | via `payments.order_id` → order buyer | baca | hanya via item sendiri | join/relasi order |
| Invoice | derived dari order | baca | invoice item sendiri | order ownership |
| BookEntitlement | `user_id` | — | — | `where user_id` |
| Reader | entitlement aktif | — | — | Gate `readBook` |
| ReadingProgress/Bookmark | `user_id` | — | — | `where user_id` |
| Review | `user_id` | moderasi | balas (buku sendiri) | `where user_id` / published |
| PublisherProfile | `publisher_profiles.user_id` | approve | self | relasi user |
| Book | `publisher_profile_id` | moderasi | self | `Book::ownedBy()` |
| PublisherBankAccount | `publisher_profile_id` | proses pencairan | self | relasi publisher |
| PublisherEarning | `publisher_profile_id` | baca | self | `forPublisher()` |
| Withdrawal | `publisher_profile_id` | proses | self | `forPublisher()` |
| Event/News/Category | — | kelola | — | published untuk publik |
| AdminAuditLog | — | baca | — | admin |
| Community | **blocked** (tanpa model) | — | — | — |

---

## 2. Cross-owner denial (teruji)

| Skenario | Hasil |
|---|---|
| Buyer A → cart/order/payment/entitlement/progress/bookmark/review Buyer B | ditolak |
| Publisher A → buku/rekening/earning/withdrawal/review-reply Publisher B | ditolak |
| Publisher A → item Publisher B dalam order multi-penerbit | item ditolak; order hanya `viewForPublisher` bila punya item sendiri |
| Buyer → `/admin/*`, publisher → `/admin/*`, buyer → `/penerbit/*` | 403 |
| Admin → `initiate` payment | ditolak |
| Admin → `update` ulasan pembeli | ditolak (hanya `moderate`) |

---

## 3. Collection query

Aturan wajib PIC:

1. Scope **sebelum** pagination/agregasi/ekspor: `Order::forBuyer($id)`, `Book::ownedBy($id)`, `PublisherEarning::forPublisher($id)`, `Withdrawal::forPublisher($id)`, `where('user_id', $id)` untuk library/progress/bookmark/review.
2. Jangan mencampur ownership dengan `orWhere` tanpa grouping.
3. Count/total hanya dari dataset ter-scope.
4. Projection publisher: jangan kirim seluruh order; pilih item milik publisher + metadata yang disetujui.
5. Field sensitif tetap memakai hidden/cast B5 (`file_path`, rekening, bukti transfer).

Test `Order::forBuyer()` mencakup positive/negative; listing endpoints belum ada.

---

## 4. Payment

- `PaymentPolicy::view/initiate` via order buyer; bukan berdasarkan ID payment.
- `viewForPublisher` hanya bila order memuat item publisher approved.
- Admin boleh melihat, **tidak** boleh menandai paid/initiate/mengubah status gateway.
- Webhook (belum dibuat) adalah trust boundary terpisah: verifikasi signature + rekonsiliasi gateway, bukan session buyer; jangan mengecualikan CSRF sebelum endpoint ada.

---

## 5. Entitlement

- Sumber tunggal: `book_entitlements` status `active` milik user untuk book.
- Preview publik ≠ hak baca penuh; cart/order pending bukan bukti pembelian.
- Pemberian entitlement tetap di business fulfillment (Ghazy/Devina); policy/gate tidak menulis data.
- Revocation mengikuti status enum; kebijakan pencabutan penuh (D-17) belum final — gate hanya menerima `active`.

---

## 6. Batas aset terlindungi

- `file_path` buku disembunyikan dari serialization (B5), tetapi **belum ada** endpoint streaming/disk privat; aset prototype berada di `public/`.
- B7 menyediakan authorization, bukan delivery. Klaim "file e-book aman" **tidak** dibuat.
- Streaming privat + signed URL tetap pekerjaan fitur (lihat 08).

---

## 7. Konsistensi transaksi

Middleware/policy memutuskan akses saat request; perubahan status bersamaan (order dibayar, akun dinonaktifkan, withdrawal diproses) tetap harus divalidasi ulang di business transaction (lock/conditional update). B7 tidak menyelesaikan concurrency.