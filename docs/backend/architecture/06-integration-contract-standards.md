# B3 / 06 — Integration Contract Standards

Contract di sini adalah **dokumen kesepakatan**, bukan interface PHP. Satu-satunya interface PHP yang disepakati adalah `App\Contracts\Payment\PaymentGateway` (C-10) karena butuh implementasi fake vs nyata.

---

## 1. Format wajib setiap kontrak

```text
Contract ID / Name / Status (Final|Provisional|Blocked)
Provider domain + Primary PIC
Consumer domains + Consumer PICs

Purpose
Business operation

Inputs   : field, type, required, trusted source (identity server / request tervalidasi / DB / provider)
Outputs  : field, type, meaning
Preconditions / Authorization / Invariants / Allowed state transitions
Data read / Data written / Side effects
Transaction boundary / Concurrency / Idempotency
Failure conditions / Error semantics / Retry / Recovery
Independent development strategy / Required seed / Required tests
Implementation phase / Change approval requirement
```

Nama tabel/kolom/status **harus** sama dengan B2 (`docs/backend/database/04-data-dictionary.md`, `07-state-machines-and-invariants.md`).

---

## 2. Aturan sumber input (trust)

| Sumber | Boleh dipercaya untuk | Tidak boleh |
|---|---|---|
| Session identity (`Auth::id()`) | user id, role, status | — |
| Request tervalidasi | pilihan user (book id, metode, nominal **input**, bookmark position) | harga, status pembayaran, ownership |
| Database | harga, status, entitlement, saldo | — |
| Provider gateway | status mentah setelah verifikasi signature + rekonsiliasi | keputusan fulfillment langsung |
| Browser (localStorage/query) | preferensi tampilan | identitas, role, harga, status bayar, kepemilikan |

---

## 3. Registry kontrak (25)

| ID | Contract | Provider | Consumers | Status | Phase | Validasi wajib |
|---|---|---|---|---|---|---|
| C-01 | CurrentIdentity | D1 Fadli | semua | Final | B6 | feature: guest/auth, status aktif |
| C-02 | BuyerProfile | D2 Fadli | — | Final (preferensi provisional) | PIC | feature: 1:1, ownership |
| C-03 | PublisherProfileAndApproval | D3 Dimas/Devina | D4, D10, admin | Final | B7/PIC | feature: approval terpisah akun |
| C-04 | CatalogQuery | D4 Vayola/Dimas | D5, D6, D8, D9 | Final | PIC | feature: hanya status published |
| C-05 | PublisherBookManagement | D4 Dimas | — | Final | PIC | feature: ownership buku |
| C-06 | CatalogModeration | D4 Lydia | — | Final | PIC | feature: audit log |
| C-07 | CartOperations | D5 Falih | D6 | Final | PIC | feature/unit |
| C-08 | PurchasableCartQuery | D5 Falih | D6 Ghazy | Final | PIC | integration: harga server |
| C-09 | CreateOrderFromCart | D6 Ghazy | D7, D8, D10 | Final | PIC | integration: transaksi & snapshot |
| C-10 | PaymentInitiation | D7 Ghazy | D6 | Final (gateway field provisional) | PIC | integration: fake gateway |
| C-11 | PaymentNotificationVerification | D7 Ghazy | — | Final (field provisional) | PIC | integration: dedupe/signature |
| C-12 | FinalizeVerifiedPayment | D7 Ghazy (coordinator) | D8, D10 | Final | PIC | integration: idempotency & atomik |
| C-13 | EntitlementAccess | D8 Devina | D7, D9, Aprila | Final | PIC | integration/security |
| C-14 | ReadingState | D8 Falih | — | Final | PIC | feature |
| C-15 | OrderHistoryQuery | D6 Ghazy | Aprila, Devina | Final | PIC | feature/security |
| C-16 | InvoiceDataQuery | D6 Ghazy (data) + Devina (render) | Devina | Final | PIC | integration |
| C-17 | PublisherSalesQuery | D10 Dimas | Lydia, Aprila | Final | PIC | integration |
| C-18 | WithdrawalWorkflow | D10 Dimas/Lydia | Aprila, admin | Final (nilai pending) | PIC | integration: concurrency |
| C-19 | ReviewOperations | D9 Falih | Vayola, Dimas, Lydia | Final (rating shape provisional) | PIC | feature/security |
| C-20 | ReviewReplyOperations | D9 Dimas | Falih | Final | PIC | feature/security |
| C-21 | ContentModeration | D9 Lydia | D9, D12 | Final | PIC | feature/audit |
| C-22 | LiteracyContentQuery | D11 Lydia | Aprila, publik | Final | PIC | feature |
| C-23 | CommunityCapability | D12 **unassigned** | — | **Provisional/Blocked** | Deferred | — |
| C-24 | AccountStatusPropagation | D1 Devina | semua | Final (efek login pending D-15) | B7 | feature/security |
| C-25 | AdminAuditTrail | D9 Devina/Lydia | admin domains | Final | B7/PIC | feature |

Detail setiap kontrak ada di `contracts/`:

| File | Kontrak |
|---|---|
| `identity-access.md` | C-01, C-02, C-24, C-25 |
| `publisher-catalog.md` | C-03, C-04, C-05, C-06 |
| `cart-checkout.md` | C-07, C-08 |
| `checkout-orders.md` | C-09 |
| `payment-gateway.md` | C-10, C-11 |
| `payment-fulfillment.md` | C-12 |
| `library-reader.md` | C-13, C-14 |
| `orders-history-invoice.md` | C-15, C-16 |
| `publisher-finance-withdrawals.md` | C-17, C-18 |
| `reviews-moderation.md` | C-19, C-20, C-21 |
| `content-community.md` | C-22, C-23 |

---

## 4. Kompatibilitas & perubahan

| Perubahan | Prosedur |
|---|---|
| Menambah output opsional | Boleh oleh provider, catat di dokumen kontrak |
| Menghapus/mengubah tipe output | Persetujuan provider + semua consumer |
| Mengubah arti status | **Wajib** koordinasi + update B2 state machine |
| Mengubah transaction boundary | Persetujuan arsitek (foundation) |
| Mengubah authorization | Persetujuan B7 owner |
| Mengubah nama tabel/kolom | Hanya lewat change proposal B4; tidak boleh langsung |

Tidak ada API versioning enterprise; cukup `Change history` di setiap file kontrak dan review PR.

---

## 5. Hubungan contract ↔ test

Setiap kontrak minimal punya:

1. **Happy path** (feature/integration test).
2. **Failure path** sesuai daftar failure contract.
3. **Security path** (unauthorized/forbidden/ownership).

Matriks test lintas domain: `12-testing-architecture.md` §3.