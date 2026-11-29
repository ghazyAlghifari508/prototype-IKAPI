# Contracts — Payment Gateway

Domain D7 (Ghazy). Skema: `payments`, `payment_notifications`, `orders`.
Field/status spesifik Midtrans **belum diverifikasi** (D-09) — kontrak memakai istilah generik; pemetaan final saat implementasi setelah membaca dokumentasi resmi.

---

## C-10 — PaymentInitiation

| Field | Isi |
|---|---|
| **Contract ID** | C-10 |
| **Status** | Final (field gateway provisional) |
| **Provider** | D7 Payment — Ghazy |
| **Consumers** | D6 Checkout, frontend (redirect/JSON) |
| **Purpose** | Membuat satu payment attempt dan memulai transaksi di gateway |

**Business operation:** pilih metode → persist attempt `pending` → panggil gateway → simpan referensi hasil.

**Inputs:** `order_id` (milik buyer), `method` (qris|va_bca|va_mandiri|va_bni|va_bri|shopeepay|credit_card — D-23), `idempotency_key` (opsional).

**Outputs:** `payment_id`, `merchant_reference`, `status=pending`, `expires_at`, `gateway_payload` (token/redirect/VA info) untuk UI.

**Preconditions:** order `awaiting_payment` & belum `expired`; nominal = `orders.total`.
**Authorization:** buyer pemilik order.
**Invariants:**
- `merchant_reference` unik, dibuat server, stabil untuk attempt tersebut.
- Satu order boleh banyak attempt; hanya satu boleh `paid`.
- Server key **tidak** dikirim ke browser; tidak ada kartu/CVV disimpan.
**Transitions:** `(none) → pending` (B2 `07` §5).
**Data written:** `payments` (attempt; insert pending sebelum call, update setelah call).
**Side effects:** panggilan HTTP ke gateway (network, bukan DB atomik).
**Transaction boundary:** **dua fase** — (1) insert `payments` pending + commit; (2) panggil gateway; (3) update `payments.gateway_transaction_id/expires_at` (commit). Tidak menahan lock DB selama network call.
**Concurrency:** submit ganda → bila ada attempt `pending` untuk order+method, kembalikan attempt itu (tidak membuat baru) atau buat baru dengan referensi berbeda sesuai keputusan produk.
**Idempotency:** per `merchant_reference`; permintaan ulang untuk attempt yang sama tidak memanggil gateway dua kali bila referensi sudah ada.

**Interface (satu-satunya PHP interface):**

```text
PaymentGateway
├── initiate(order, method) : GatewayInitiation {reference, token/redirect, expires_at, raw_status}
├── fetchStatus(merchantReference) : GatewayStatus {normalized, raw, amount, paid_at?}
├── verifyNotification(payload, headers) : VerifiedNotification {valid, merchant_reference, gross_amount, raw_status, dedupe_hash}
└── cancelOrExpire(merchantReference) : Result   (hanya bila provider mendukung)
```

**Implementasi:** `FakePaymentGateway` (dev/testing) + `MidtransPaymentGateway` (PIC, setelah dokumentasi). Fake **tidak** boleh aktif di production (`APP_ENV` guard) dan **tidak** menandai order paid langsung.

**Failure:** gateway menolak → attempt `failed`; timeout/unknown → attempt tetap `pending`, `last_verified_at` diisi saat rekonsiliasi; gateway 5xx → `502` ke UI, order tidak berubah.
**Error semantics:** JSON `{ok:false, code:gateway_unavailable|invalid_method|order_not_payable}`; Blade redirect dengan flash.
**Retry/Recovery:** user membuat attempt baru (C-10) atau job rekonsiliasi memanggil `fetchStatus`.

### Sequence — (1) initiation sukses & (2) provider gagal

```mermaid
sequenceDiagram
    participant B as Buyer
    participant A as Laravel (D7)
    participant DB as MySQL
    participant G as Gateway
    B->>A: POST payment (order, method)
    A->>DB: insert payments(pending, merchant_reference)
    A->>G: initiate(reference, amount, method)
    alt success
        G-->>A: token/VA/expiry
        A->>DB: update payments(gateway_transaction_id, expires_at)
        A-->>B: payment UI info
    else provider failure/timeout
        G--xA: error / no response
        A->>DB: update attempt (failed or tetap pending)
        A-->>B: error / status pending
    end
```

---

## C-11 — PaymentNotificationVerification

| Field | Isi |
|---|---|
| **Contract ID** | C-11 |
| **Status** | Final (field gateway provisional) |
| **Provider** | D7 Payment — Ghazy |
| **Consumers** | C-12 (finalization), monitoring |
| **Purpose** | Menerima callback gateway, memverifikasi, dan mencatat bukti secara idempoten |

**Business operation:** verifikasi signature & nominal → dedupe → simpan notification → tentukan efek status.

**Inputs:** HTTP body (payload gateway), headers, source (webhook), **tanpa session**.
**Outputs:** `notification_id`, `processing_result` (`accepted|ignored|rejected`), `payment_id` (nullable), status payment baru.

**Preconditions:** endpoint `POST /webhooks/midtrans`; CSRF dikecualikan khusus; transport HTTPS di production.
**Authorization:** verifikasi provider (signature + rekonsiliasi), bukan session.
**Invariants:**
- `payment_notifications.payload_hash` unik → callback ganda tidak berefek.
- `gross_amount` harus sama dengan `payments.amount` dan `orders.total`; selisih → `rejected`.
- Status `paid` tidak boleh turun menjadi status lain.
- Notification tidak langsung memberi entitlement; efek bisnis lewat C-12.
**Transitions:** memetakan status gateway → `payments.status` (B2 `07` §5): settlement→paid, deny/cancel→failed, expire→expired.
**Data written:** `payment_notifications`, `payments` (status/paid_at/last_verified_at), `orders` **hanya** lewat C-12.
**Side effects:** memicu C-12 pada transisi ke `paid`.
**Transaction boundary:** verifikasi + insert notification + update payment + memanggil finalization dalam satu transaksi lokal (finalization sendiri transaksional).
**Concurrency:** dua callback bersamaan → payload_hash unik; update payment bersyarat `WHERE status='pending'`.
**Idempotency:** wajib; duplikat → `200` `ignored`.

**Failure:**
| Kondisi | Respons |
|---|---|
| Signature invalid | `401/403`, `rejected`, tidak ada efek |
| Payment tidak ditemukan | catat notification (`payment_id=null`, `ignored`), `200`, alert |
| Nominal tidak cocok | `rejected`, tidak ada efek, alert |
| Callback duplikat | `200` `ignored` |
| Status tidak dikenal | `ignored`, alert untuk dipetakan |
**Error semantics:** selalu balas 2xx untuk kasus yang sudah dicatat (agar gateway tidak retry tanpa akhir), kecuali signature invalid.
**Retry/Recovery:** rekonsiliasi terjadwal memanggil `fetchStatus` (C-10) untuk attempt pending lama.

### Sequence — (3) pending, (4) verified success, (5) duplicate, (6) out-of-order

```mermaid
sequenceDiagram
    participant G as Gateway
    participant W as Webhook (D7)
    participant DB as MySQL
    participant F as Finalization (C-12)
    G->>W: notification (pending)
    W->>DB: insert notification (hash unik) + payments.status=pending
    W-->>G: 200
    G->>W: notification (settlement)
    W->>DB: insert notification + guard payments pending→paid
    W->>F: FinalizeVerifiedPayment
    F->>DB: order paid + entitlement + earnings (atomik)
    W-->>G: 200
    G->>W: notification (settlement) ulang
    W->>DB: insert gagal (hash) → ignored
    W-->>G: 200
    Note over W: status lama (mis. expired) tidak menimpa paid
```

### Sequence — (7) expired & (8) retry/reconciliation

```mermaid
sequenceDiagram
    participant S as Scheduler
    participant DB as MySQL
    participant G as Gateway
    participant B as Buyer
    S->>DB: orders awaiting_payment & expires_at < now
    S->>DB: orders=expired, payments pending→expired
    B->>DB: retry checkout/payment (attempt baru)
    S->>G: fetchStatus(merchant_reference) untuk pending lama
    G-->>S: normalized status
    S->>DB: sync jika berbeda (guard: paid tidak turun)
```

**Independent development:** fake gateway mengembalikan pending/paid/failed/expired/duplikat/provider-failure untuk test; tidak butuh kredensial Midtrans.
**Required tests:** signature invalid, amount mismatch, duplicate, out-of-order, unknown payment, expired sync, no entitlement without verified payment.
**Phase:** PIC Ghazy (setelah B5; fake bisa disiapkan B12 bila dibutuhkan shared testing).
**Change approval:** Ghazy + B12 (test double) + Devina/Dimas (konsumen efek).