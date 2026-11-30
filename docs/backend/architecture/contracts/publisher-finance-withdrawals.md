# Contracts — Publisher Finance & Withdrawals

Domain D10: earnings (Dimas, ditulis saat finalisasi), pencairan (Dimas mengajukan, Lydia memproses). Konsumen: Aprila (status), admin.

---

## C-17 — PublisherSalesQuery & EarningsRecording

| Field | Isi |
|---|---|
| **Contract ID** | C-17 |
| **Status** | Final (nilai fee pending D-12, timing D-18) |
| **Provider** | D10 Finance — Dimas |
| **Consumers** | D7 Ghazy (record saat C-12), Lydia (monitoring), Aprila (status/pesanan masuk), Dimas (dashboard) |
| **Purpose** | Satu sumber pendapatan penerbit per item lunas + query penjualan/saldo |

### Operasi A — Record earning (internal, dipanggil C-12)

**Input (trusted, server):** `order_item_id`, `publisher_profile_id`, `gross_amount` (= `order_items.subtotal`), `platform_fee_amount` (0/NULL sampai D-12), `net_amount`.
**Output:** `earning_id`, `created` (bool).
**Preconditions:** order `paid`; item belum punya earning.
**Invariants:** `UNIQUE(order_item_id)`; `net = gross − fee` (I-10); hanya order lunas (I-11).
**Transaction:** di dalam transaksi C-12.
**Idempotency:** insert-or-ignore; duplikat → `created=false` tanpa error.
**Failure:** constraint duplicate → no-op; publisher/item tidak konsisten → exception → rollback.

### Operasi B — Query penjualan & saldo

**Input:** `publisher_profile_id` (dari C-01/ownership), rentang tanggal, filter status.
**Output:**
- `sales[]`: `order_reference`, `date` (paid_at), `book_title` (snapshot), `quantity`, `gross`, `fee`, `net`, `status`.
- `summary`: `gross_total`, `fee_total`, `net_total`.
- `balance`: `available` = Σ net status `available`; `reserved` = Σ `reserved`; `withdrawn` = Σ `withdrawn`; `pending` = Σ `pending`.
- `withdrawal_eligible`: bool + `minimum` (nilai pending D-13).

**Authorization:** hanya penerbit pemilik data; admin read untuk monitoring; tidak ada akses lintas penerbit.
**Invariants:** tidak ada tabel saldo mutable; semua dari agregasi `publisher_earnings`; angka bukan dari browser.
**Transitions:** `pending → available → reserved → withdrawn`; `reserved → available` saat reject (C-18).
**Data read:** `publisher_earnings`, `order_items`, `orders`.
**Data written:** operasi A saja.
**Transaction boundary:** A atomik dengan C-12; B read-only.
**Concurrency:** B membaca snapshot konsisten (tidak perlu lock); A dijaga unique.
**Failure:** `409 duplicate_earning` diperlakukan idempoten; `403` akses penerbit lain.
**Tests:** earning tidak dobel; net=gross−fee; saldo = agregasi; filter periode.
**Phase:** PIC Dimas (A dibutuhkan untuk C-12 → urutan: C-17A sebelum C-12 selesai).
**Change approval:** Dimas + Ghazy + Lydia.

---

## C-18 — WithdrawalWorkflow

| Field | Isi |
|---|---|
| **Contract ID** | C-18 |
| **Status** | Final (minimum/schedule/proof actor pending D-13/D-14) |
| **Provider** | D10 — Dimas (request), Lydia (process) |
| **Consumers** | Aprila (status), admin dashboard |
| **Purpose** | Satu state machine pencairan dengan reservasi saldo dan audit |

### Operasi

| Operasi | Aktor | Input | Output |
|---|---|---|---|
| Request | Publisher (Dimas) | `amount`, rekening tujuan (snapshot), persetujuan | `withdrawal_id`, `status=requested`, `reserved` |
| Review | Admin (Lydia) | `withdrawal_id` | `status=under_review` |
| Approve | Admin | `withdrawal_id` | `status=approved` |
| Reject | Admin | `withdrawal_id`, `reason` (wajib) | `status=rejected`, dana kembali `available` |
| Complete | Admin | `withdrawal_id`, `proof_path` | `status=completed`, earning `withdrawn` |
| Read status | Publisher/Aprila | filter | daftar + histori status |

### Preconditions
- Request: publisher `approved`, user `active`, rekening terdaftar, `amount ≥ minimum` (D-13), `amount ≤ available`.
- Complete: status `approved`, bukti tersedia (D-14 menentukan pengunggah).

### Authorization
- Request: publisher pemilik saldo.
- Review/approve/reject/complete: admin (Lydia).
- Read: pemilik, admin, Aprila (status read untuk halaman terkait).

### Invariants (B2 `07` I-12)
- Σ earning `reserved` untuk withdrawal = `withdrawals.amount`.
- Saldo tidak boleh negatif; dua pengajuan paralel tidak boleh memakai dana sama.
- Satu withdrawal tidak diproses dua kali (guard status).
- Reject mengembalikan **semua** earning terkait ke `available` + `withdrawal_id=NULL`.
- Complete memindahkan `reserved → withdrawn` permanen.
- Snapshot rekening tidak berubah setelah request.
- Setiap transisi menulis `withdrawal_status_histories` + `admin_audit_logs` (untuk aksi admin).

### Transitions
`requested → under_review → approved → completed`; `under_review|approved → rejected`; `requested → rejected` (B2 `07` §7).

### Data read / written

| Operasi | Read (lock) | Write |
|---|---|---|
| Request | `publisher_earnings` available **FOR UPDATE**, `publisher_bank_accounts` | `withdrawals` insert, earnings → `reserved` + `withdrawal_id`, history |
| Approve/Reject | `withdrawals` **FOR UPDATE** | status, history, audit; reject: earnings → available |
| Complete | `withdrawals` **FOR UPDATE**, earnings | status, earnings → withdrawn, history, audit |

### Transaction boundary
Setiap operasi = satu transaksi DB. Tidak ada network call (transfer bank di luar sistem) di dalam transaksi.

### Concurrency
- Request bersamaan: lock earning rows + validasi ulang `Σ available`; kedua request tidak boleh melebihi saldo.
- Approve/complete ganda: conditional update `WHERE status=?`; kedua → no-op/409.
- Lock ordering: withdrawals → earnings (konsisten).

### Idempotency
Transisi diulang dengan status yang sama = no-op sukses; tidak menulis history ganda.

### Failure
| Kondisi | Respons |
|---|---|
| Saldo kurang | `409 insufficient_balance` |
| Di bawah minimum | `422 below_minimum` |
| Rekening tidak ada | `409 bank_account_required` |
| Transisi tidak sah | `409 invalid_transition` |
| Bukan pemilik/admin | `403` |

### Error semantics
Blade: redirect + flash; JSON: `{ok:false, code}`.

### Retry / recovery
Rejected → dana kembali; approved macet → admin dapat complete/reject; rekonsiliasi manual oleh admin tercatat di audit.

### External payout
Transfer bank **manual di luar sistem**; tidak ada provider payout. Status `completed` menandakan admin menyatakan transfer dilakukan (bukan bukti API).

### Independent development
Seed earnings `available` untuk 2 penerbit + withdrawal `requested/completed/rejected`; Dimas & Lydia bekerja tanpa Midtrans.
**Required tests:** saldo tidak melebihi; double request; reject mengembalikan dana; complete sekali; audit & history.
**Phase:** PIC Dimas (request) + Lydia (process), setelah C-17.
**Change approval:** Dimas + Lydia + Aprila.

---

## Alur

```mermaid
flowchart TD
  E["publisher_earnings available"] -->|request + lock| W["withdrawals requested"]
  W --> R["under_review"]
  R -->|approve| A["approved"]
  R -->|reject| J["rejected"]
  A -->|complete + proof| C["completed"]
  A -->|reject| J
  J -->|release| E
  C -->|finalize| X["earnings withdrawn"]
```