# Contracts — Orders, History & Invoice

Domain D6 (Ghazy) menyediakan data; konsumen Aprila (riwayat) dan Devina (invoice). Publisher incoming orders lewat filter kepemilikan.

---

## C-15 — OrderHistoryQuery

| Field | Isi |
|---|---|
| **Contract ID** | C-15 |
| **Status** | Final |
| **Provider** | D6 Orders — Ghazy |
| **Consumers** | Aprila (riwayat pembelian, UC-17), Devina (invoice/eligibility), Dimas (pesanan masuk via projection), Lydia (monitoring read) |
| **Purpose** | Satu query resmi untuk membaca transaksi sesuai hak akses |

**Business operation:** list/detail order milik aktor dengan filter status, pencarian referensi, dan detail item/pembayaran.

### Inputs / Outputs

| Field | Type | Meaning |
|---|---|---|
| `status` | enum\|null | filter `awaiting_payment|paid|cancelled|expired` |
| `q` | string\|null | cari `orders.reference` |
| `page`, `per_page` | int | pagination |
| `order_id`/`reference` | — | detail |
| **Output list** | array | `reference`, `status`, `total`, `currency`, `created_at`, `paid_at`, `item_count`, `first_item` (ringkas) |
| **Output detail** | objek | items snapshot, `payment_status` (dari `payments` terakhir relevan), `payment_method`, `invoice_eligible` |

**Preconditions:** authenticated.
**Authorization:**
- Buyer: hanya `orders.buyer_user_id = C-01.user_id`.
- Publisher: hanya `order_items.publisher_profile_id` miliknya; **bukan** seluruh order (privacy boundary).
- Admin: read untuk monitoring/moderasi (bukan mengubah status lewat sini).
**Invariants:**
- Status yang ditampilkan berasal dari `orders.status`/`payments.status`, bukan string JS.
- Item yang ditampilkan untuk penerbit hanya miliknya.
- Tidak ada mutasi.
**Transitions:** read-only (perubahan status lewat C-09/ghazy/C-12).
**Data read:** `orders`, `order_items`, `payments`, `publisher_profiles`.
**Data written:** tidak ada.
**Transaction boundary:** read konsisten saja.
**Concurrency:** tidak ada.
**Idempotency:** read.

**Failure:** `401`; `403` order milik orang lain; `404` referensi tidak ada (buyer lain → **404**, bukan 403, untuk menghindari kebocoran).
**Error semantics:** Blade 404; JSON `404/403` sesuai policy.
**Independent development:** seed 4 order per status + multi-penerbit.
**Tests:** IDOR (buyer lain), publisher hanya item sendiri, filter/pagination.
**Phase:** PIC Aprila (consumer) dengan provider Ghazy; Dimas memakai projection sama.
**Change approval:** Ghazy + Aprila + Devina + Dimas.

---

## C-16 — InvoiceDataQuery

| Field | Isi |
|---|---|
| **Contract ID** | C-16 |
| **Status** | Final |
| **Provider** | D6 (data) + D8 (render, Devina) |
| **Consumers** | Devina (UC-22/35), Dimas (invoice penjualan penerbit) |
| **Purpose** | Menyediakan data invoice deterministik dari transaksi (tanpa tabel invoice — D-08) |

**Business operation:** validasi eligibility + ambil snapshot transaksi untuk dirender (HTML cetak/PDF).

### Inputs / Outputs

| Field | Meaning |
|---|---|
| `order_id`/`reference` | sumber |
| `actor` | buyer pemilik atau publisher penerbit item |
| **Output** | nomor invoice (= `orders.reference`, tanpa skema nomor baru), `issued_at` (paid_at), identitas penerbit/buyer yang relevan, items (judul, qty, harga, subtotal), total, metode & status pembayaran, `eligible` |

**Preconditions:** order `paid`; actor berhak (buyer pemilik / publisher item / admin).
**Authorization:** policy ownership; publisher hanya invoice item miliknya.
**Invariants:**
- Invoice **tidak** memakai harga/profil terkini; semua dari snapshot order + identitas saat ini hanya untuk data penerbit yang stabil.
- Tidak ada perhitungan pajak/fee baru; `service_fee` mengikuti order.
- Tidak ada nomor invoice terpisah (D-08); bila nanti dibutuhkan, change proposal.
- Invoice tidak tersedia untuk order bukan `paid` (UC-22/35).
**Transitions:** read-only.
**Data read:** `orders`, `order_items`, `payments`, `buyer_profiles`, `publisher_profiles`.
**Data written:** tidak ada (PDF generation = file sementara, tidak disimpan di B3).
**Side effects:** tidak ada.
**Transaction boundary:** read-only.
**Concurrency/idempotency:** read; render deterministik.

**Failure:** `404` order tidak ada/bukan miliknya; `409 invoice_not_eligible` (belum lunas).
**Error semantics:** Blade 404/redirect; JSON `409`.
**Independent development:** seed order paid + item multi-penerbit.
**Tests:** invoice hanya setelah paid; publisher tidak melihat item penerbit lain; angka = snapshot.
**Phase:** PIC Devina (buyer invoice) / Dimas (penerbit invoice).
**Change approval:** Devina + Dimas + Ghazy.

---

## Hubungan ke fitur lain

```text
orders (paid)
   ├── C-15 → riwayat pembelian (Aprila)
   ├── C-16 → invoice (Devina, Dimas)
   ├── C-13 → entitlement (Devina)
   └── C-17 → earnings/sales (Dimas)
```

Tidak ada PIC yang boleh membuat tabel/listing transaksi duplikat (B3 §19.1).