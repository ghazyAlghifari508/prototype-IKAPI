# B2 / 07 — State Machines & Business Invariants

Design-only. Setiap status punya pemilik perubahan, transisi sah, dan efek samping. Implementasi transisi = B5/B7 (tidak di B2).

---

## 1. Account status — `users.status`

| Current | Trigger | Next | Actor/domain | Conditions | Side effects |
|---|---|---|---|---|---|
| active | admin menonaktifkan | inactive | Admin (UC-40) | — | Login ditolak (B6); data & histori tetap |
| inactive | admin mengaktifkan | active | Admin | — | Login diizinkan lagi |
| active/inactive | admin suspend (pelanggaran) | suspended | Admin | Alasan dicatat di `admin_audit_logs` | Login ditolak; konten publik dapat disembunyikan (B7) |
| suspended | admin memulihkan | active | Admin | — | Login diizinkan |

Terminal: tidak ada. Efek pasti pada login **belum ditetapkan** (B1 G-26 → D-15); desain menandai bahwa B6/B7 wajib menegakkan `status != active → tolak`.

---

## 2. Publisher approval — `publisher_profiles.status`

| Current | Trigger | Next | Actor/domain | Conditions | Side effects |
|---|---|---|---|---|---|
| pending | admin approve (UC-40) | approved | Admin | Data & nomor IKAPI valid | Tulis `publisher_verifications` (approved), `approved_at`, audit log; akses portal penerbit aktif (B7) |
| pending | admin reject (UC-40) | rejected | Admin | Alasan wajib | Tulis verifikasi (rejected)+reason, audit log; email (B6) |
| rejected | penerbit memperbaiki & ajukan ulang (UC-28) | pending | Penerbit | Data baru | Verifikasi baru ditambahkan (riwayat tetap) |

Terminal: `approved` tidak terminal (bisa dinonaktifkan melalui `users.status`); `rejected` bukan terminal (boleh ajukan ulang).

---

## 3. Book status — `books.status`

| Current | Trigger | Next | Actor/domain | Conditions | Side effects |
|---|---|---|---|---|---|
| draft | penerbit publish (UC-32) | published | Penerbit | File & harga valid | `published_at` diisi; muncul di katalog |
| published | penerbit unpublish | draft | Penerbit | — | Hilang dari katalog; entitlement lama tetap |
| published | admin take down (UC-41) | taken_down | Admin | Alasan dicatat | Hilang dari katalog; audit log; notifikasi penerbit |
| taken_down | admin memulihkan | published | Admin | Perbaikan diterima | Muncul kembali |
| any | penerbit/admin arsipkan | archived | Penerbit/Admin | — | Tidak dapat dibeli; entitlement tetap |

Catatan: verifikasi pra-terbit (BPMN TO-BE) belum menjadi state terpisah — **provisional** (B1 C-05).

---

## 4. Order status — `orders.status`

| Current | Trigger | Next | Actor/domain | Conditions | Side effects |
|---|---|---|---|---|---|
| awaiting_payment | payment attempt `paid` terverifikasi | paid | Payment domain (sistem) | Nominal & signature valid; order belum paid | `paid_at`; pembuatan entitlement + earnings (atomik, doc 08) |
| awaiting_payment | pembeli batalkan | cancelled | Buyer (UC-13 alt) | — | `cancelled_at`; cart boleh diisi ulang (kebijakan B3) |
| awaiting_payment | melewati `payment_expires_at` | expired | Sistem (job) | Tidak ada attempt `paid` | `cancelled_at`/`expired` tercatat; kode bayar nonaktif |
| paid | refund disetujui | cancelled/refunded | **Unresolved** (G-24) | — | Belum dirancang; jangan diimplementasikan sebelum keputusan |
| cancelled/expired | — | — | — | Terminal | — |

```mermaid
stateDiagram-v2
    [*] --> awaiting_payment: checkout
    awaiting_payment --> paid: payment verified
    awaiting_payment --> cancelled: buyer cancels
    awaiting_payment --> expired: deadline passed
    paid --> [*]
    cancelled --> [*]
    expired --> [*]
```

`paid` bersifat terminal kecuali refund disetujui (D-17).

---

## 5. Payment status — `payments.status`

| Current | Trigger | Next | Actor/domain | Conditions | Side effects |
|---|---|---|---|---|---|
| pending | callback `settlement`/verified check | paid | Payment domain | `amount` = `orders.total`; signature valid; payment belum paid | `paid_at`, `last_verified_at`; memicu fulfillment order (sekali) |
| pending | callback deny/cancel/failure | failed | Payment domain | — | Attempt ditutup; order tetap `awaiting_payment` sampai expiry/retry |
| pending | melewati `expires_at` | expired | Sistem | Tidak ada pembayaran | Attempt ditutup |
| pending | user ganti metode | cancelled | Payment domain | — | Attempt ditutup; attempt baru dibuat |
| paid | — | — | — | Terminal | — |
| failed/expired/cancelled | retry (attempt baru) | (row baru `pending`) | Payment domain | Order belum paid/expired | Tidak mengubah status attempt lama |

```mermaid
stateDiagram-v2
    [*] --> pending: create attempt
    pending --> paid: settlement verified
    pending --> failed: deny/cancel
    pending --> expired: deadline
    pending --> cancelled: replaced
    failed --> [*]
    expired --> [*]
    cancelled --> [*]
    paid --> [*]
```

Aturan keras: hanya satu attempt per order boleh `paid` (dijaga transaksi + cek `orders.status`).

---

## 6. Entitlement — `book_entitlements.status`

| Current | Trigger | Next | Actor/domain | Conditions | Side effects |
|---|---|---|---|---|---|
| active | refund/revocation disetujui | revoked | Admin (kebijakan belum ada) | Keputusan bisnis | `revoked_at`; reader ditolak (B7) |
| revoked | pemulihan | active | Admin | — | Akses kembali |

Pembuatan `active` bukan transisi (insert saat fulfillment). Revocation **belum disepakati** (D-17); kolom disiapkan.

---

## 7. Withdrawal — `withdrawals.status`

| Current | Trigger | Next | Actor/domain | Conditions | Side effects |
|---|---|---|---|---|---|
| requested | admin mulai review | under_review | Admin (UC-44) | — | Histori status; `reviewed_at/by` |
| requested/under_review | admin setujui | approved | Admin | Rekening & data valid | — |
| under_review | admin tolak | rejected | Admin | Alasan wajib | Histori; reserved earning dikembalikan ke available |
| approved | admin transfer & unggah bukti | completed | Admin | `proof_path` terisi (D-14) | `completed_at`; earning `reserved → withdrawn`; audit log |
| approved | admin batalkan | rejected | Admin | Alasan | Sama seperti penolakan |

```mermaid
stateDiagram-v2
    [*] --> requested: publisher submits
    requested --> under_review: admin opens
    requested --> rejected: direct reject
    under_review --> approved: verified
    under_review --> rejected: invalid data
    approved --> completed: transfer + proof
    approved --> rejected: cancelled
    rejected --> [*]
    completed --> [*]
```

---

## 8. Review & moderation

### `reviews.status`
| Current | Trigger | Next | Actor | Conditions | Side effects |
|---|---|---|---|---|---|
| published | admin hide | hidden | Admin (UC-42) | Laporan valid | Tidak tampil publik; rating tidak dihitung (B5) |
| published/hidden | admin remove | removed | Admin | Pelanggaran berat | Hilang permanen dari tampilan |
| hidden | admin restore | published | Admin | Banding diterima | Tampil kembali |
| removed | — | — | — | Terminal | — |

### Konten komunitas (`community_topics.status`, `community_replies.status`) — provisional
`published → removed` (admin, UC moderasi diskusi); `removed` terminal. Tidak ada restore pada v1 desain.

### `community_members.status`
`active → left` (user), `active → removed` (admin), `left/removed → active` (join ulang). Unique `(community_id,user_id)` berarti join ulang = update status, bukan baris baru.

---

## 9. Business invariant register

| ID | Invariant | Related entities | Database enforcement | Application enforcement | Owner | Required test |
|---|---|---|---|---|---|---|
| I-01 | `orders.reference` unik | orders | UNIQUE | Generator referensi | Ghazy | Duplicate insert gagal |
| I-02 | Satu earning per order item | publisher_earnings | UNIQUE(order_item_id) | Fulfillment sekali | Ghazy/Dimas | Fulfillment ganda tidak menambah baris |
| I-03 | Satu entitlement per user+buku | book_entitlements | UNIQUE(user_id,book_id) | Insert idempoten | Devina | Retry gagal tidak duplikat |
| I-04 | `merchant_reference` unik | payments | UNIQUE | Generator server | Ghazy | Retry membuat referensi baru |
| I-05 | Callback ganda tidak berefek ganda | payment_notifications | UNIQUE(payload_hash) | Guard transisi status | Ghazy | Kirim payload sama 2× |
| I-06 | Order paid tidak berubah item/harga | order_items | Tidak ada UPDATE path | Immutability di service | Ghazy | Update setelah paid ditolak |
| I-07 | Item milik penerbit yang benar | order_items ↔ books | Tidak bisa (lintas tabel) | Validasi saat checkout | Ghazy | Item dengan publisher salah ditolak |
| I-08 | `total = subtotal − discount + fee` | orders | CHECK tidak lintas kolom kompleks (bisa) | Hitung server saat checkout | Ghazy | Total tidak konsisten ditolak |
| I-09 | `Σ order_items.subtotal = orders.subtotal` | orders/items | — | Transaksi checkout | Ghazy | — |
| I-10 | `net = gross − fee` | publisher_earnings | CHECK (opsional) | Service | Dimas | — |
| I-11 | Earning hanya dari order `paid` | earnings ↔ orders | — | Fulfillment transaction | Ghazy | Order pending tidak menghasilkan earning |
| I-12 | Withdrawal ≤ saldo available | withdrawals ↔ earnings | — | `SELECT ... FOR UPDATE` + validasi | Dimas/Lydia | Dua request paralel tidak melebihi saldo |
| I-13 | Parent reply satu topik | community_replies | Tidak bisa | Validasi sebelum insert | Tanpa PIC | Parent dari topik lain ditolak |
| I-14 | Ulasan butuh entitlement | reviews ↔ entitlements | — | Policy B7 | Falih | Ulasan tanpa pembelian ditolak |
| I-15 | Bukti hanya saat completed | withdrawals | CHECK (proof IS NULL OR status='completed') opsional | Service | Lydia | — |
| I-16 | Rating 1–5 | reviews | CHECK | Validasi form | Falih | Nilai 0/6 ditolak |
| I-17 | Diskon 0–100 | books | CHECK | Validasi | Dimas | — |
| I-18 | `ends_at >= starts_at` | events | CHECK | Validasi | Lydia | — |
| I-19 | Status hanya berubah via transisi sah | semua status | Enum aplikasi | Service/observer | domain owner | Transisi terlarang ditolak |
| I-20 | Stock/kuantitas e-book = 1 | cart_items/order_items | CHECK(quantity>=1) | Aturan e-book (D-22) | Falih/Ghazy | — |

**Klaim yang tidak dibuat:** database tidak dapat menjaga I-07, I-09, I-11, I-12, I-13, I-14 secara mandiri; semuanya membutuhkan transaksi/validasi aplikasi (B3/B5).

---

## 10. Sinkronisasi status lintas entitas

| Kejadian | Efek atomik yang harus terjadi bersamaan |
|---|---|
| Payment `paid` terverifikasi | `payments.paid_at`, `orders.status=paid`, `orders.paid_at`, insert `book_entitlements` (per item), insert `publisher_earnings` (per item) |
| Order `expired` | `orders.status=expired`, attempt `pending` → `expired` |
| Withdrawal `completed` | `withdrawals.completed_at`, `publisher_earnings.status=withdrawn` untuk earning terkait, audit log |
| Withdrawal `rejected` | earning `reserved` → `available`, `withdrawal_id` → NULL |
| Book `taken_down` | katalog query otomatis menyaring; entitlement tidak diubah |

Detail transaksi & urutan lock ada di `08-payment-and-financial-architecture.md`.