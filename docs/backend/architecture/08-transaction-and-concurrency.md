# B3 / 08 — Transaction & Concurrency Architecture

Design-only. Semua mekanisme memakai MySQL + Laravel yang sudah ada; tanpa Redis/distributed lock tambahan.

---

## 1. Matriks transaksi

| Operation | Data read | Data written | Atomicity required | Concurrency risk | Protection strategy | Owner |
|---|---|---|---|---|---|---|
| Add/remove cart item (C-07) | `books`, `cart_items` | `carts`, `cart_items` | Satu statement | double-click / dua tab | `UNIQUE(cart_id,book_id)` + upsert | Falih |
| Checkout create order (C-09) | cart, books (lock baris cart opsional) | `orders`, `order_items`, `cart_items` (delete) | **Ya** | double submit, cart berubah, harga berubah | DB transaction + revalidasi + `idempotency_key` + `UNIQUE(orders.reference)` | Ghazy |
| Payment initiation (C-10) | order | `payments` | **Tidak** (2 fase) | submit ganda | insert pending→commit→call gateway→update; cek attempt pending | Ghazy |
| Notification handling (C-11) | `payments`, `orders` | `payment_notifications`, `payments` | **Ya** (lokal) | callback ganda/paralel | `UNIQUE(payload_hash)`, guard `status='pending'` | Ghazy |
| Finalize payment (C-12) | payment/order **FOR UPDATE**, items | payment, order, entitlements, earnings | **Ya** | dua callback/finalize paralel | lock ordering + conditional update + UNIQUE | Ghazy (coord) |
| Grant entitlement (C-13) | order item | `book_entitlements` | Bagian dari C-12 | duplikat | `UNIQUE(user_id,book_id)` + firstOrCreate | Devina |
| Record earning (C-17A) | order item | `publisher_earnings` | Bagian dari C-12 | duplikat | `UNIQUE(order_item_id)` | Dimas |
| Withdrawal request (C-18) | earnings available **FOR UPDATE** | `withdrawals`, earnings (reserved), history | **Ya** | dua request paralel | row lock + validasi ulang Σ available | Dimas |
| Withdrawal approve/reject/complete | withdrawal **FOR UPDATE** | withdrawal, earnings, history, audit | **Ya** | double process | conditional update `WHERE status=?` | Lydia |
| Publisher approval (C-03) | publisher | publisher, verifications, audit | **Ya** | double decision | `WHERE status='pending'` | Devina |
| Book take down (C-06) | book | book status, audit | **Ya** | double action | conditional update | Lydia |
| Review moderation (C-21) | report, review | report, review, audit | **Ya** | double decision | guard report `pending` | Lydia |
| Account status (C-24) | user | user status, audit | **Ya** | — | conditional update | Devina |
| Progress/bookmark (C-14) | entitlement | progress/bookmarks | Satu baris | dua tab | upsert | Falih |
| Review create (C-19) | entitlement | reviews | Satu baris | double submit | `UNIQUE(user_id,book_id)` | Falih |
| Rekonsiliasi status (job) | payments pending | payments | **Ya** per attempt | status terbaru menimpa | guard tidak menurunkan `paid` | Ghazy |
| Order expiry (job) | orders awaiting + payments pending | orders, payments | **Ya** per order | race dengan callback | lock order, guard status | Ghazy |

---

## 2. Mekanisme dan kapan dipakai

| Mekanisme | Dipakai untuk | Tidak dipakai untuk |
|---|---|---|
| DB transaction | checkout, finalize, withdrawal, approval/moderasi | read-only page |
| Unique constraint | reference, merchant ref, payload hash, entitlement, earning, review, bookmark | validasi format |
| Row lock (`FOR UPDATE`) | payment/order finalization, earnings saat reserve, withdrawal process | seluruh query baca |
| Conditional update (`WHERE status=?`) | semua transisi state | — |
| Idempotency key | checkout | endpoint read |
| Rekonsiliasi job | payment pending/unknown | efek bisnis (bukan pengganti transaksi) |
| FK | integritas referensial | invariant lintas kolom (lihat B2 `05` §7) |

**Dilarang:** `SELECT ... FOR UPDATE` global pada semua read; lock Redis/distributed; menahan transaction selama HTTP call gateway.

---

## 3. Lock ordering (hindari deadlock)

```text
C-12 : payments → orders → book_entitlements → publisher_earnings
C-18 : withdrawals → publisher_earnings
```

Semua service mengikuti urutan ini. Tidak ada service yang mengunci earnings lalu payments.

---

## 4. Efek eksternal & efek sekunder

| Efek | Sinkron/async | Jika gagal |
|---|---|---|
| Panggilan gateway (initiate/status) | sync, **di luar** transaksi DB | attempt failed/pending; user retry; rekonsiliasi |
| Email notifikasi | queue (async) setelah commit | tidak membatalkan transaksi; retry queue |
| PDF invoice | on-demand, tidak disimpan | user retry |
| Audit log aksi admin | **sinkron di dalam** transaksi | rollback aksi (audit wajib) |
| Browser callback | sinyal UI saja | tidak memengaruhi status server |

Prinsip: **critical effects** (entitlement/earning/status) sinkron & atomik; **secondary effects** (email, analytics) async dengan retry.

---

## 5. Recovery & rekonsiliasi

| Skenario | Tindakan |
|---|---|
| Payment `paid` tetapi order masih `awaiting_payment` | jalankan ulang C-12 (idempoten) |
| Notification tersimpan tapi finalization gagal | retry/reconcile; guard mencegah efek ganda |
| Gateway timeout saat initiate | attempt tetap `pending`; cek status sebelum membuat attempt baru |
| Withdrawal stuck `under_review` | admin lanjutkan/reject; tercatat audit |
| Earning `reserved` tetapi withdrawal hilang | **tidak boleh terjadi** (FK RESTRICT); jika data tidak konsisten → script rekonsiliasi manual + audit |
| Order expired tetapi callback settlement datang | aturan: pembayaran yang tetap valid → rekonsiliasi; **keputusan bisnis** (D-17/G-28), jangan dikarang |

---

## 6. Batasan yang diakui

- Concurrency diuji nanti di B12 (feature test paralel terbatas); B3 tidak menjalankan test.
- Tidak ada isolasi serializable; memakai default InnoDB + kunci baris selektif.
- Payout bank di luar sistem; sistem hanya mencatat status & bukti.
- Idempotency checkout yang disarankan bergantung pada `idempotency_key`; tabel/kolom tambahan (bila diperlukan) = change proposal B4.