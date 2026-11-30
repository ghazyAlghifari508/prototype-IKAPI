# Contracts — Cart → Checkout

Domain D5 (Falih) → D6 (Ghazy). Risiko konflik tertinggi (satu halaman/modul frontend, B1 `10`).

---

## C-07 — CartOperations

| Field | Isi |
|---|---|
| **Contract ID** | C-07 |
| **Status** | Final |
| **Provider** | D5 Cart — Falih |
| **Consumers** | D6 Checkout (via C-08), frontend buyer |
| **Purpose** | Satu-satunya penulis isi keranjang |

**Business operation:** tambah/hapus/ubah item keranjang milik buyer.

**Inputs**

| Field | Type | Required | Trusted source |
|---|---|---|---|
| `book_id` | bigint | ya | request tervalidasi |
| `quantity` | smallint | tidak (default 1) | request; aturan e-book = 1 (D-22) |
| buyer identity | — | ya | C-01 (session) |

**Outputs:** `cart_id`, `items[]` (`book_id`, `title`, `cover_path`, `price` **read-only display**, `quantity`), `count`, `subtotal_display`.

**Preconditions:** buyer authenticated & aktif; buku `purchasable` (C-04).
**Authorization:** hanya cart milik sendiri (`carts.user_id = C-01.user_id`).
**Invariants:**
- Satu `carts` per user; unik `(cart_id, book_id)`; `quantity ≥ 1`.
- Harga di UI hanya tampilan; **bukan** harga transaksi.
- Item buku yang menjadi `taken_down` tetap dapat ditampilkan sebagai unavailable, tidak otomatis dihapus (keputusan B3: tampilkan + tandai).
**Transitions:** item aktif → dihapus (user) / dikonsumsi checkout (C-09).
**Data read:** `books` (via C-04), `cart_items`.
**Data written:** `carts` (create on first add), `cart_items`.
**Side effects:** badge count.
**Transaction boundary:** satu operasi item = satu transaksi kecil (`INSERT ... ON DUPLICATE KEY`/guard).
**Concurrency:** dua tab menambah item sama → unique constraint + upsert; tidak ada lost update.
**Idempotency:** add item idempoten (upsert), remove idempoten.

**Failure:** `401` guest; `403` bukan pemilik; `404` buku tidak ada; `409` buku tidak purchasable; `422` qty tidak sah.
**Error semantics:** JSON `{ok:false, code, message}` untuk AJAX; Blade fallback redirect.
**Retry:** aman.

**Independent development:** seeder cart terisi; tidak perlu CRUD checkout.
**Required seed:** cart 2 item + cart kosong.
**Tests:** ownership, unique item, qty rule, unavailable book.
**Phase:** PIC Falih (B5+).

**Change approval:** Falih + Ghazy (consumer langsung).

---

## C-08 — PurchasableCartQuery

| Field | Isi |
|---|---|
| **Contract ID** | C-08 |
| **Status** | Final |
| **Provider** | D5 Cart — Falih (data), D4 Catalog — Vayola (harga/status) |
| **Consumers** | D6 Checkout — Ghazy |
| **Purpose** | Menyediakan cart tervalidasi + harga server untuk checkout, tanpa memberi checkout akses tulis cart |

**Business operation:** resolve cart buyer (atau subset item terpilih) menjadi kumpulan item valid dengan harga terkini dari server.

**Inputs**

| Field | Type | Required | Trusted source |
|---|---|---|---|
| buyer identity | — | ya | C-01 |
| `selected_book_ids[]` | bigint[] | tidak | request tervalidasi (harus subset cart) |

**Outputs**

| Field | Type | Meaning |
|---|---|---|
| `cart_id` | bigint | keranjang sumber |
| `items[]` | array | `book_id`, `publisher_profile_id`, `book_title` (snapshot source), `book_slug`, `unit_price`, `discount_percent`, `effective_unit_price`, `quantity`, `line_subtotal` |
| `invalid_items[]` | array | `book_id`, `reason` (`unavailable`, `price_missing`, `not_in_cart`) |
| `subtotal` | int | Σ line_subtotal |
| `currency` | char(3) | IDR |
| `can_checkout` | bool | true bila ≥1 item valid dan tidak ada invalid terpilih |

**Preconditions:** authenticated buyer aktif; cart ada.
**Authorization:** cart milik buyer.
**Invariants:** harga dari `books` saat query; item yang tidak purchasable tidak boleh masuk `items`; `publisher_profile_id` diturunkan dari buku (bukan input).
**Transitions:** read-only.
**Data read:** `cart_items`, `books`, `publisher_profiles`.
**Data written:** tidak ada.
**Side effects:** tidak ada.
**Transaction boundary:** read dalam satu snapshot konsisten (repeatable read/`DB::transaction` read).
**Concurrency:** harga/buku dapat berubah setelah query; C-09 **wajib revalidasi di dalam transaksi**.
**Idempotency:** read idempoten.

**Failure:** `401`; cart kosong → `can_checkout=false` + `reason=empty`; item tidak valid → didaftar di `invalid_items`, bukan exception.
**Error semantics:** checkout memutuskan status (lihat C-09): kosong → `409 cart_empty`; item invalid terpilih → `409 invalid_items`.
**Retry:** aman.

**Independent development:** seeder cart + buku; Ghazy tidak menunggu C-07 selesai.
**Tests:** harga server (bukan payload), item milik user lain tidak terbaca, unavailable terdeteksi, tidak ada mutation.
**Phase:** PIC Falih (provider), konsumsi Ghazy.

**Change approval:** Falih + Ghazy.

---

## Alur (gambar)

```mermaid
sequenceDiagram
    participant B as Buyer
    participant C as Cart (Falih)
    participant K as Checkout (Ghazy)
    participant DB as MySQL
    B->>C: add/remove item (C-07)
    C->>DB: upsert cart_items
    B->>K: POST /keranjang/checkout
    K->>C: PurchasableCartQuery (C-08)
    C->>DB: read cart + books (harga server)
    C-->>K: items, subtotal, invalid_items
    K->>DB: revalidate + create order (C-09, transaksi)
    K-->>B: redirect pembayaran
```

**Pembagian UI/JS (B9):** markup keranjang & overlay pembayaran dipecah menjadi partial + modul terpisah (`cart.js` [Falih], `payment.js` [Ghazy]); sampai pemisahan dilakukan, perubahan pada file bersama wajib koordinasi (B1 `10`).