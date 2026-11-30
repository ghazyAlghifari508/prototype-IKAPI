# Contract — Payment → Fulfillment

Domain D7 (Ghazy) sebagai coordinator; provider D8 (Devina) dan D10 (Dimas).

---

## C-12 — FinalizeVerifiedPayment

| Field | Isi |
|---|---|
| **Contract ID** | C-12 |
| **Status** | Final |
| **Provider** | D7 Payment — Ghazy (coordinator) |
| **Consumers** | C-11 (webhook), rekonsiliasi, monitoring |
| **Purpose** | Satu-satunya operasi yang mengubah pembayaran terverifikasi menjadi order lunas + entitlement + pendapatan penerbit |

**Business operation:** dalam satu transaksi: kunci payment/order, validasi nominal, ubah status, berikan hak baca, catat earning.

### Inputs

| Field | Type | Required | Trusted source |
|---|---|---|---|
| `payment_id` atau `merchant_reference` | bigint/string | ya | C-11 (server) |
| verified status | enum(`paid`) | ya | C-11 verifikasi |
| `gross_amount` dari provider | int | ya | C-11 (dibandingkan) |

### Outputs

| Field | Meaning |
|---|---|
| `order_id`, `order.status=paid`, `paid_at` |
| `entitlements_created` | jumlah baris baru (0 bila sudah ada) |
| `earnings_created` | jumlah baris baru (0 bila sudah ada) |
| `already_finalized` | bool (idempoten) |

### Preconditions
- Notification verified (C-11) dengan `gross_amount == payments.amount == orders.total`.
- Payment attempt `pending`; order `awaiting_payment`.

### Authorization
- Internal only (dipanggil dari webhook/rekonsiliasi); tidak ada endpoint publik.

### Invariants (B2 `07` I-02..I-06)
- `payments.status='paid'` hanya sekali; `orders.status='paid'` hanya sekali.
- Satu entitlement per `(user_id, book_id)`; satu earning per `order_item_id`.
- Order `paid` tidak boleh kembali ke status lain tanpa refund (D-17).
- Item & total snapshot tidak berubah.
- Tidak ada efek parsial: gagal di langkah mana pun → rollback penuh.
- Efek **tidak** boleh diberikan dua kali untuk dua callback berbeda.

### Transitions
`payments: pending → paid`; `orders: awaiting_payment → paid`; `book_entitlements: insert active`; `publisher_earnings: insert pending|available` (status awal menunggu D-18).

### Data read / written

| Langkah | Read | Write |
|---|---|---|
| 1 | `payments` FOR UPDATE, `orders` | — |
| 2 | `order_items` | — |
| 3 | — | `payments.status/paid_at/last_verified_at` |
| 4 | — | `orders.status/paid_at` (guard status) |
| 5 | `book_entitlements` | insert bila belum ada |
| 6 | `publisher_earnings` | insert per item bila belum ada |
| 7 | — | `admin_audit_logs` (opsional, aksi sistem tidak wajib) |

### Side effects
- Perpustakaan & reader dapat diakses (C-13).
- Riwayat/invoice/sales tersedia melalui query (C-15/C-16/C-17).
- Notifikasi email (deferred G-11) di luar transaksi.

### Transaction boundary
Satu transaksi MySQL untuk langkah 1–6. Tidak ada network call di dalam transaksi. Kegagalan → rollback total; C-11 mengembalikan respons gagal agar gateway retry, atau rekonsiliasi mengulang.

### Concurrency
- Dua finalize paralel: lock baris payment + guard `WHERE status='pending'`; pemenang menjalankan efek, yang kalah mengembalikan `already_finalized=true`.
- Lock ordering: payments → orders → entitlements → earnings (konsisten untuk menghindari deadlock).

### Idempotency
Wajib. Duplikat → sukses idempoten tanpa efek baru. Unique constraint B2 menjadi jaring pengaman terakhir.

### Failure
| Kondisi | Perilaku |
|---|---|
| Nominal tidak cocok | tidak ada efek; `rejected` di C-11; alert |
| Payment/order bukan pending | idempoten: kembalikan state saat ini |
| Provider entitlement gagal (mis. constraint) | rollback; retry |
| Error DB sementara | rollback; retry oleh webhook/rekonsiliasi |

### Error semantics
Internal: exception domain (`PaymentMismatch`, `InvalidTransition`) ditangkap C-11 → `rejected`/`ignored`. Tidak ada pesan internal ke browser.

### Retry / recovery
Rekonsiliasi: untuk payment `paid` yang order-nya masih `awaiting_payment` (kegagalan setelah payment update), jalankan ulang finalization — guard membuatnya aman.

### Ownership split (wajib)
| Efek | Provider | Implementasi |
|---|---|---|
| Update payment/order | D7 Ghazy | C-12 coordinator |
| Grant entitlement | D8 Devina | `Library\GrantEntitlement` (C-13) dipanggil di dalam transaksi |
| Record earning | D10 Dimas | `Finance\RecordPublisherEarnings` (C-17) dipanggil di dalam transaksi |

Dilarang: Ghazy menulis langsung `book_entitlements`/`publisher_earnings` dengan logika sendiri; Devina/Dimas membuat finalization alternatif.

**Independent development:** Devina/Falih memakai seeder entitlement; Ghazy memakai fake gateway; integration test C-12 dijalankan saat ketiga provider tersedia (B12 target).
**Required tests:** double callback; double finalize; nominal mismatch; rollback on provider failure; entitlement/earning tidak dobel; status tidak turun.
**Phase:** PIC Ghazy (setelah C-13/C-17 tersedia) — urutan implementasi: C-13 & C-17 provider dulu, lalu C-12.
**Change approval:** Ghazy + Devina + Dimas.

---

## Alur finalisasi

```mermaid
flowchart TD
  A["C-11: notification verified"] --> B["C-12: lock payment + order"]
  B --> C{"payment pending & amount match?"}
  C -->|tidak| D["no-op / rejected + alert"]
  C -->|ya| E["payments=paid"]
  E --> F["orders=paid (guard)"]
  F --> G["C-13 GrantEntitlement per item"]
  G --> H["C-17 RecordEarnings per item"]
  H --> I["commit"]
  I --> J["library / invoice / sales siap dibaca"]
```