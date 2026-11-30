# B5 / 03 — Enum & State Reference

12 native PHP backed enums di `app/Enums`. Nilai persis B2 `07-state-machines-and-invariants.md` dan B4 constraints.

**Penting:** enum hanya merepresentasikan nilai; **transisi tidak ditegakkan** oleh enum atau model cast. Enforcement = B7/feature (B2 I-19).

---

## 1. Daftar enum

| Enum | Backing | Cases (urutan = nilai) | Model.attribute | State machine B2 |
|---|---|---|---|---|
| `UserRole` | string | `buyer`, `publisher`, `admin` | `User.role` | §1 identity |
| `AccountStatus` | string | `active`, `inactive`, `suspended` | `User.status` | §1 account |
| `PublisherStatus` | string | `pending`, `approved`, `rejected` | `PublisherProfile.status` | §2 approval |
| `BookStatus` | string | `draft`, `published`, `taken_down`, `archived` | `Book.status` | §3 book |
| `OrderStatus` | string | `awaiting_payment`, `paid`, `cancelled`, `expired` | `Order.status` | §4 order |
| `PaymentStatus` | string | `pending`, `paid`, `failed`, `expired`, `cancelled` | `Payment.status` | §5 payment |
| `EntitlementStatus` | string | `active`, `revoked` | `BookEntitlement.status` | §6 entitlement |
| `WithdrawalStatus` | string | `requested`, `under_review`, `approved`, `rejected`, `completed` | `Withdrawal.status`, `WithdrawalStatusHistory.from_status/to_status` | §7 withdrawal |
| `ReviewStatus` | string | `published`, `hidden`, `removed` | `Review.status` | §8 review |
| `ReportStatus` | string | `pending`, `actioned`, `dismissed` | `ContentReport.status` | §8 moderation |
| `EarningStatus` | string | `pending`, `available`, `reserved`, `withdrawn`, `reversed` | `PublisherEarning.status` | B2 `08` §8 |
| `ContentStatus` | string | `draft`, `published`, `archived` | `Event.status`, `NewsArticle.status` | §10 content |

---

## 2. Pure helper (tidak mengubah state)

| Helper | Semantik |
|---|---|
| `OrderStatus::isPayable()` | hanya `AwaitingPayment` |
| `OrderStatus::isTerminal()` | `Paid`, `Cancelled`, `Expired` |
| `PaymentStatus::isSuccessful()` | `Paid` |
| `PaymentStatus::isTerminal()` | selain `Pending` |
| `EntitlementStatus::isActive()` | `Active` |
| `WithdrawalStatus::isTerminal()` | `Rejected`, `Completed` |
| `WithdrawalStatus::isOpen()` | bukan terminal |
| `ReviewStatus::isVisible()` | `Published` |
| `ReportStatus::isOpen()` | `Pending` |
| `EarningStatus::isWithdrawable()` | `Available` |
| `ContentStatus::isPublished()` | `Published` |
| `Payment::isPaid()`, `Payment::isPending()` | membaca status persisted |
| `User::isActive()` | `AccountStatus::Active` |

Tidak ada helper yang memanggil gateway, menulis DB, atau memfinalisasi pembayaran.

---

## 3. Batas status eksternal

| Konsep | Representasi |
|---|---|
| Status gateway mentah (mis. `settlement`, `deny`) | `Payment.gateway_status` (`VARCHAR(30)`, nullable) — **string**, bukan enum |
| Normalsasi gateway → internal | Belum diimplementasi (PIC Ghazy, C-11) |
| Status pesanan vs pembayaran | Enum terpisah; tidak ada pemetaan 1:1 otomatis |
| Status akun vs approval penerbit | Enum terpisah (`AccountStatus` vs `PublisherStatus`), tidak digabung |
| Moderasi buku (`taken_down`) vs publikasi | Keduanya di `BookStatus` (bukan enum terpisah) sesuai B2 |
| Status laporan vs status konten | `ReportStatus` (laporan) ≠ `ReviewStatus`/`ContentStatus` (target) |

Nilai tak dikenal dari database akan menggagalkan cast enum (tidak ada fallback yang menaikkan privilege). Ditemukan 0 nilai tak dikenal pada data lokal (DB kosong; tabel bisnis baru).

---

## 4. Yang belum diimplementasikan

- Pengecekan transisi (mis. `awaiting_payment → paid` hanya oleh C-12).
- Validasi kombinasi status lintas tabel.
- Normalisasi status gateway.
- Pemberian label UI (label tampilan tetap di Blade/JS sampai B9).

Semua itu menjadi tanggung jawab B7/PIC sesuai `07-state-machines-and-invariants.md` dan kontrak B3.