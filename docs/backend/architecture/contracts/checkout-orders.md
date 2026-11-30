# Contract — Checkout → Order

Domain D6 (Ghazy). Produsen order; konsumen D7 (payment), D8 (entitlement), D10 (finance), Aprila/Devina (riwayat/invoice).

---

## C-09 — CreateOrderFromCart

| Field | Isi |
|---|---|
| **Contract ID** | C-09 |
| **Status** | Final |
| **Provider** | D6 Orders — Ghazy |
| **Consumers** | D7 Payment (attaches attempts), D8 Library (sumber entitlement), D10 Finance (sumber earning), C-15/C-16 |
| **Purpose** | Satu-satunya cara membuat order beserta snapshot item dan nilai finansial |

### Inputs

| Field | Type | Required | Trusted source |
|---|---|---|---|
| buyer identity | — | ya | C-01 (session) |
| validated cart result | — | ya | C-08 (server) |
| `selected_book_ids[]` | bigint[] | tidak | request tervalidasi |
| `idempotency_key` | string (uuid) | **ya** (rekomendasi) | hidden form/session per checkout attempt |
| payment method | string | tidak | dipilih pada C-10, bukan di sini |

### Outputs

| Field | Type | Meaning |
|---|---|---|
| `order_id` | bigint | PK |
| `reference` | string | `IKP-YYYYMMDD-NNN`, unik |
| `status` | enum | `awaiting_payment` |
| `items[]` | array | snapshot: `book_id`, `publisher_profile_id`, `book_title`, `book_slug`, `unit_price`, `quantity`, `discount_amount`, `subtotal` |
| `subtotal`, `discount_total`, `service_fee`, `total` | int | nilai server-side |
| `payment_expires_at` | datetime | deadline (nilai final: D-13/G-28) |
| `existing_order_id` | bigint\|null | bila idempotency key sudah dipakai |

### Preconditions
- Buyer authenticated & `active`.
- Cart memiliki ≥1 item valid (C-08 `can_checkout=true`).
- Buku `purchasable` saat **revalidasi di dalam transaksi**.

### Authorization
- Hanya buyer pemilik cart; tidak ada endpoint order untuk pihak lain.

### Invariants
- `orders.reference` unik; `order_items` unik `(order_id, book_id)`.
- `orders.total = subtotal − discount_total + service_fee` (I-08).
- `Σ order_items.subtotal = orders.subtotal` (I-09).
- Snapshot (`book_title`, `unit_price`, `discount_amount`, `publisher_profile_id`) **tidak berubah** setelah dibuat (I-06).
- Harga diambil dari DB saat transaksi; payload browser tidak dipercaya.
- `order_items.publisher_profile_id` = pemilik buku (I-07).
- Fee/earning: `service_fee` 0 dan `platform_fee_amount` NULL sampai D-12.

### Transitions
`(none) → awaiting_payment` (B2 `07` §4). Order tidak dibuat dalam status lain.

### Data read
`cart_items`, `books`, `publisher_profiles`, `orders` (cek idempotency).

### Data written
`orders`, `order_items`, `carts/cart_items` (konsumsi item), opsional `admin_audit_logs` (tidak; bukan aksi admin).

### Side effects
- Item keranjang **dihapus** setelah order berhasil dibuat (keputusan B3; opsi restorasi saat order `cancelled/expired` mengikuti BR-19 — implementasi di PIC).
- Halaman pembayaran dapat dibuka.

### Transaction boundary
Satu transaksi DB: revalidasi harga/status → insert `orders` → insert `order_items` → hapus `cart_items` → (opsional) insert `payments` kosong **tidak** dilakukan di sini (attempt dibuat C-10). Kegagalan salah satu → rollback penuh.

### Concurrency
- Double-click/dua tab: `idempotency_key` + unique `reference`; request kedua mengembalikan order yang sama (`existing_order_id`) atau `409`.
- Cart berubah bersamaan: item yang hilang saat revalidasi → `409 invalid_items`; order tidak dibuat.
- Tidak memakai lock global; lock hanya baris cart saat dibaca (opsional `FOR UPDATE` pada `cart_items` cart tersebut).

### Idempotency
Wajib untuk mencegah order ganda. Strategi: key disimpan pada session/hidden field, dicek dalam transaksi; tanpa tabel tambahan pada B3 (bila dibutuhkan, B4 dapat menambah unique `(buyer_user_id, idempotency_key)` — **change proposal**).

### Failure
| Kondisi | Respons |
|---|---|
| Guest | `401` |
| Akun tidak aktif | `403 account_inactive` |
| Cart kosong | `409 cart_empty` |
| Item tidak valid/tidak tersedia | `409 invalid_items` (detail di payload) |
| Harga berubah sejak tampil | `409 price_changed` + ringkasan baru (UI menampilkan ulang) |
| Pelanggaran unik referensi (retry) | `200` order yang sama (idempoten) atau `409` |
| Buku sudah dimiliki (pembelian ulang dilarang) | `409 already_owned` — **hanya bila D-17/aturan disetujui** |

### Error semantics
JSON `{ok:false, code, message, details}` untuk AJAX; Blade: redirect + flash error. Tidak ada order parsial.

### Retry / recovery
Aman diulang dengan idempotency key yang sama; tanpa key, risiko order ganda dicegah unique reference + cek order terakhir identik (best effort) — rekomendasi key wajib.

### Independent development
Ghazy memakai seed cart + buku; C-08 provider (Falih) kontrak stabil; tidak butuh payment gateway nyata.

### Required seed
Cart 1–3 buku; order existing 4 status; buku multi-penerbit.
### Required tests
Transaksi & rollback; snapshot tidak berubah saat harga berubah; total konsisten; idempotency; ownership; cart dikonsumsi hanya saat sukses.

### Phase
PIC Ghazy setelah B5 (butuh C-04/C-08).

### Change approval
Ghazy + Falih (cart) + Devina/Aprila/Dimas (consumer snapshot).

---

## Aturan tambahan

- Order **tidak** menyimpan status pembayaran di kolom terpisah; status payment ada di `payments` (B2 §14).
- `payment_expires_at` diisi saat order dibuat; nilai/batas waktu final menunggu keputusan (G-28).
- Pembatalan (`orders.cancel`) dan expiry job mengikuti B2 `07` §4; implementasi PIC Ghazy.