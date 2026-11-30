# B2 / 08 — Payment & Financial Architecture

Design-only. Tidak ada SDK Midtrans, webhook, atau transaksi yang dijalankan. Field spesifik gateway **tidak dikarang**; pemetaan final diverifikasi pada B3 terhadap dokumentasi resmi (D-09).

---

## 1. Pemisahan tanggung jawab

| Konsep | Tabel | Arti |
|---|---|---|
| Pembelian | `orders` + `order_items` | Apa yang dibeli, harga saat beli, penerbit penerima pendapatan |
| Percobaan bayar | `payments` | Satu upaya pembayaran; bisa banyak per order |
| Bukti callback | `payment_notifications` | Payload gateway ternormalisasi + dedupe |
| Hak baca | `book_entitlements` | Akses buku yang sah |
| Pendapatan penerbit | `publisher_earnings` | Satu baris per item lunas |
| Pencairan | `withdrawals` + `withdrawal_status_histories` | Penarikan saldo + audit |

Tidak ada kolom status pembayaran di `orders` selain `orders.status` yang dinormalisasi; status mentah gateway hanya di `payments.gateway_status`/`payment_notifications.gateway_status`.

---

## 2. Alur uang (business process)

```mermaid
flowchart TD
  A["Buyer<br/>cart_items"] --> B["Checkout<br/>order + order_items<br/>(harga & publisher snapshot)"]
  B --> C["Create payment attempt<br/>merchant_reference unik<br/>status=pending"]
  C --> D["Gateway (Midtrans)<br/>QRIS/VA/e-wallet/kartu"]
  D -->|callback| E["payment_notifications<br/>payload_hash unik"]
  E --> F{"signature & amount valid?<br/>payment masih pending?"}
  F -->|tidak| G["rejected/ignored<br/>tidak ada efek bisnis"]
  F -->|ya| H["TRANSAKSI:<br/>payments=paid<br/>orders=paid<br/>+entitlements<br/>+earnings"]
  H --> I["Perpustakaan / reader<br/>(Devina, Falih)"]
  H --> J["Riwayat & invoice<br/>(Aprila, Devina)"]
  H --> K["Laporan penjualan penerbit<br/>(Dimas)"]
  K --> L["Available earnings"]
  L --> M["Withdrawal request<br/>(Dimas)"]
  M --> N["Admin review/transfer/bukti<br/>(Lydia)"]
  N --> O["Completed → earnings withdrawn"]
  M --> P["Rejected → dana kembali available"]
```

Garis tebal = operasi atomik dalam satu DB transaction (poin H). Di luar itu, efek turunan adalah query/read model.

---

## 3. Cardinality & identifier

| Relasi | Cardinality | Bukti/keputusan |
|---|---|---|
| Order → Payment | 1 : N (attempts) | Retry di BPMN TO-BE; `payment_expires_at` (D-06) |
| Payment → Notification | 1 : N | Gateway dapat mengirim ulang |
| Order → Order item | 1 : N | Minimal 1; multi-publisher per item |
| Order item → Earning | 1 : 1 (UNIQUE) | Mencegah pencatatan ganda |
| User + Book → Entitlement | 1 : 1 (UNIQUE) | Satu hak baca per buku |
| Withdrawal → Earning | 1 : N (reservation) | Satu pencairan mereservasi banyak earning |

Identifier:

| Identifier | Dibuat oleh | Unik | Fungsi |
|---|---|---|---|
| `orders.reference` | Server saat checkout | UQ | Nomor pesanan publik/invoice |
| `payments.merchant_reference` | Server per attempt | UQ | Referensi ke gateway |
| `payments.gateway_transaction_id` | Gateway | IX | Rekonsiliasi |
| `payment_notifications.payload_hash` | Server (sha256 payload ternormalisasi) | UQ | Dedupe callback (I-05) |

`payload_hash` dipilih karena gateway tidak dijamin menyediakan event ID unik (B2 §14.5); normalisasi payload harus stabil (urutan field tetap).

---

## 4. Status mapping (internal vs gateway)

| Internal `payments.status` | Pemicu internal | Status gateway yang diharapkan (nama final diverifikasi B3) |
|---|---|---|
| `pending` | attempt dibuat | pending / menunggu |
| `paid` | settlement/capture valid | settlement, capture |
| `failed` | deny/cancel/failure | deny, cancel, failure |
| `expired` | `expires_at` lewat / expire dari gateway | expire |
| `cancelled` | diganti attempt baru oleh user | — |

`orders.status` **tidak** mengikuti setiap status gateway: hanya `paid` (dari settlement) dan `expired`/`cancelled` (dari aturan order). Pemetaan satu-ke-satu dilarang (B2 §14.4).

---

## 5. Idempotency & pencegahan efek ganda

| Lapisan | Mekanisme |
|---|---|
| Penerimaan callback | `UNIQUE(payment_notifications.payload_hash)`; duplikat = insert ditolak, respons sukses tanpa efek |
| Verifikasi | Signature + `gross_amount` dibandingkan dengan `payments.amount` & `orders.total` (server-side) |
| Transisi payment | `UPDATE payments SET status='paid' WHERE id=? AND status='pending'` — affected rows 0 berarti sudah diproses |
| Fulfillment | `orders.status` guard (`WHERE status='awaiting_payment'`) di transaksi yang sama |
| Entitlement | `UNIQUE(user_id,book_id)` + insert-or-ignore |
| Earning | `UNIQUE(order_item_id)` |
| Withdrawal complete | guard `WHERE status='approved'` |

Tidak ada handler/queue yang diimplementasikan pada B2; ini spesifikasi perilaku untuk B3.

---

## 6. Transaksi fulfillment (spesifikasi, bukan implementasi)

Satu DB transaction, urutan:

1. Lock/guard payment attempt (`status='pending'`).
2. Verifikasi nominal vs `orders.total` (dan vs `payments.amount`).
3. `payments.status='paid'`, `paid_at`, `last_verified_at`.
4. Guard `orders.status='awaiting_payment'` → `paid`, `paid_at`.
5. Untuk setiap `order_items`: insert `book_entitlements` (user, book, order_item, granted_at) — abaikan duplikat.
6. Untuk setiap `order_items`: insert `publisher_earnings` (gross=subtotal, fee=platform_fee_amount ?? 0, net=subtotal−fee, status=`pending`/`available` sesuai kebijakan D-13).
7. Insert `admin_audit_logs` bila diperlukan (tidak wajib untuk aksi sistem).
8. Commit; kegagalan di langkah mana pun → rollback penuh.

Efek yang **tidak** boleh terjadi di luar transaksi ini: menambah akses buku, menambah pendapatan.

---

## 7. Retry & expiry

- Retry = buat `payments` baru (`merchant_reference` baru); attempt lama tetap `failed/expired/cancelled`.
- Order tetap `awaiting_payment` sampai `payment_expires_at`; job expiry (B3, queue `database`) menutup order + attempt `pending`.
- Tidak ada unique pada `payments.order_id` (D-06); hanya `merchant_reference`.
- Perpanjangan deadline = keputusan produk (G-28), belum dirancang.

---

## 8. Model finansial penerbit

| Konsep | Sumber | Rumus/definisi |
|---|---|---|
| Gross sales | `order_items.subtotal` (hanya order `paid`) | Σ per penerbit |
| Platform fee | `order_items.platform_fee_amount` / `publisher_earnings.platform_fee_amount` | **Belum ditetapkan** (D-12); default 0 |
| Net earning | `publisher_earnings.net_amount` | gross − fee (CHECK opsional) |
| Available balance | query | Σ `net_amount` where status=`available` |
| Reserved | query | Σ `net_amount` where status=`reserved` |
| Withdrawn | query | Σ `net_amount` where status=`withdrawn` |
| Pending | query | Σ `net_amount` where status=`pending` |

Tidak ada tabel saldo mutable. Saldo = agregasi `publisher_earnings`; ini mencegah dua nilai saldo yang bisa menyimpang (B2 §17). Bila performa menuntut snapshot, B4 dapat menambah tabel cache dengan aturan rekonsiliasi — belum diusulkan sekarang.

Fee: UI checkout menulis “Gratis”, invoice fixture memakai 10%, proposal menyebut “apabila disepakati” → **konflik**; kolom `NULL`/0 sampai keputusan (D-12). Earings dengan fee 0 berarti pendapatan penuh; bukan klaim kebijakan.

---

## 9. Withdrawal reservation (spesifikasi)

1. Hitung available = Σ earnings `available` (lock rows `FOR UPDATE`).
2. Validasi `amount` ≥ minimum (D-13) dan ≤ available.
3. Insert `withdrawals` status `requested` + snapshot rekening.
4. Update N earnings terpilih: `status='reserved'`, `withdrawal_id`.
5. Insert `withdrawal_status_histories`.

Saat `completed`: earnings `reserved → withdrawn`. Saat `rejected`: `reserved → available`, `withdrawal_id=NULL`. Histori status selalu ditulis.

**Yang dicegah:** dua pengajuan paralel memakai dana yang sama (lock + validasi), pencairan melebihi saldo, dana terkunci permanen saat ditolak.

---

## 10. Sensitive data

- Tidak ada penyimpanan server key, nomor kartu, CVV, PIN.
- `payment_notifications` menyimpan payload **ternormalisasi + hash**, bukan payload mentah penuh (redaksi & retensi: B3).
- Snapshot rekening pada `withdrawals` **terenkripsi** dan hanya dibaca admin/pemilik.
- Bukti transfer di disk privat; akses via signed URL (B7).

---

## 11. Keputusan terbuka yang memengaruhi domain ini

| ID | Pertanyaan | Dampak schema | Status |
|---|---|---|---|
| D-12 | Persentase fee platform | nilai kolom fee/earning (struktur tidak berubah) | Requires approval |
| D-13 | Minimum & jadwal pencairan | validasi, bukan schema | Requires approval |
| D-14 | Pengunggah bukti transfer (admin vs penerbit) | pemilik field `proof_path`/policy | Requires approval (B1 G-07) |
| D-17 | Refund/revocation entitlement | status tambahan + transisi | Requires approval |
| D-18 | Kapan earning menjadi `available` (langsung vs H+7) | `available_at` | Requires approval |
| D-09 | Nama field/status gateway | pemetaan kolom di B3 | Verify with official docs |

Tidak satu pun mengubah struktur inti order/payment/entitlement; hanya nilai/field tambahan.