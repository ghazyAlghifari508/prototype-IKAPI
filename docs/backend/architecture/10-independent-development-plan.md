# B3 / 10 — Independent Development Plan

Design-only. Tujuan: 8 PIC mulai bekerja paralel setelah B12 tanpa menunggu fitur satu sama lain, tetap memakai schema/identity/status/kontrak yang sama.

---

## 1. Mekanisme

| Mekanisme | Dipakai untuk | Batas |
|---|---|---|
| Shared migrations + models (B4/B5) | semua domain | PIC tidak mengubah schema tanpa proposal |
| Seeder/factory (B8) | dependency **data** | seed harus memenuhi invariant (mis. earning hanya dari order paid) |
| Kontrak terdokumentasi (doc `contracts/`) | dependency **behavior** | provider wajib ada sebelum integration test |
| Fake gateway (C-10) | Ghazy & test | hanya dev/test, guard `APP_ENV`, bukan bypass production |
| Test double/seed entitlement | Devina/Falih/Aprila | tidak menggantikan C-13 nyata untuk integration |
| Akun development (B8) | login semua PIC | status/role bervariasi |

---

## 2. Data dependency vs behavior dependency

| Jenis | Contoh | Solusi | Bukan solusi |
|---|---|---|---|
| Data | Devina butuh order `paid` | seeder order paid + item | membuat order sendiri dengan status palsu di DB nyata |
| Data | Vayola butuh buku published | seeder buku | hardcode di view |
| Behavior | C-12 butuh grant entitlement | kontrak C-13 + implementasi Devina | Ghazy menulis `book_entitlements` sendiri |
| Behavior | C-12 butuh earning | kontrak C-17A + Dimas | Ghazy mencatat earning sendiri |
| Behavior | Reader butuh cek akses | C-13 | cek `localStorage`/URL |

---

## 3. PIC readiness matrix

| PIC | Required foundation | Required seeded data | Required contracts | Temporary development strategy | Final integration dependency |
|---|---|---|---|---|---|
| **Fadli** | B4 users, B5 model, B6 auth, B7 middleware | admin; buyer aktif/verifikasi/inactive; publisher pending/approved/rejected | C-01, C-02, C-24 | Halaman auth demo diganti bertahap; profil pakai akun seed | C-24 keputusan efek nonaktif (D-15) |
| **Ghazy** | B4 orders/payments, B5 model, B6 auth | cart terisi, buku, order 4 status, payment attempts, notif | C-04, C-08, C-09, C-10, C-11, C-12, C-13, C-17 | Fake gateway + cart seed; finalization boleh ditunda | C-13 (Devina) & C-17A (Dimas) untuk C-12 penuh |
| **Falih** | B4 cart/review/reader, B5, B6, B7 | buku published, entitlement, progress, ulasan | C-04, C-07, C-13, C-14, C-19 | Bekerja dari entitlement seed | C-13 nyata |
| **Dimas** | B4 publisher/finance, B5, B7 | publisher approved + rekening, buku, earnings available, withdrawal | C-03, C-05, C-17, C-18, C-20 | Seed earning/withdrawal valid | C-17A dipanggil C-12 (bila finalization aktif) |
| **Devina** | B4 entitlement, B5, B7 | order paid, entitlement, publisher pending/rejected, admin | C-13, C-15, C-16, C-24 | Entitlement & invoice dari seed | C-12 untuk grant otomatis |
| **Lydia** | B4 moderation/payout/content, B5, B7 | report, withdrawal queue, buku, event/artikel | C-06, C-18, C-21, C-22 | Seed laporan & pencairan | C-18 provider (Dimas) |
| **Vayola** | B4 books/categories, B5, B8 | buku published/draft/taken_down, kategori, penerbit | C-04 | Baca seed; filter server/klien | C-04 stabil |
| **Aprila** | B4 orders/entitlements/finance, B5 | riwayat 4 status, library, pesanan masuk, pencairan | C-15, C-16(read), C-17, C-18(read), C-22 | Read-only dari seed | C-15 provider (Ghazy) |

---

## 4. Parallel workflow

```mermaid
flowchart TD
  F["Foundation B4-B8<br/>(schema, model, auth, authz, seed)"] --> D["Distribution (B9 + branch)"]
  D --> P1["Fadli: auth/profil"]
  D --> P2["Vayola: katalog"]
  D --> P3["Falih: cart/review/reader"]
  D --> P4["Ghazy: checkout/payment"]
  D --> P5["Devina: library/invoice/admin"]
  D --> P6["Dimas: publisher/finance"]
  D --> P7["Lydia: moderasi/pencairan/content"]
  D --> P8["Aprila: riwayat/agenda"]
  P3 --> I1["C-13 integration"]
  P4 --> I1
  P5 --> I1
  P6 --> I2["C-17 integration"]
  P4 --> I2
  I1 --> B12["B12: foundation & integration tests"]
  I2 --> B12
```

---

## 5. Definisi fondasi selesai (B12)

PIC memiliki: schema + model + auth/authz + seed + kontrak + ownership + environment + testing procedure + jalur integrasi (B3 §29).

**Bukan** syarat: seluruh business workflow tiap PIC selesai. Integration lintas domain diuji setelah provider masing-masing tersedia; B12 menetapkan baseline & mencatat yang belum.

---

## 6. Risiko

| Risiko | Mitigasi |
|---|---|
| PIC membuat logic sendiri untuk entitlement/payment status | kontrak C-12/C-13 eksplisit; review PR |
| Seed melanggar invariant | seeder B8 diuji (earning hanya dari paid, dll.) |
| Fake gateway dipakai sebagai bypass | guard env + tidak ada route publik |
| PIC menunggu fitur lain | data seed vs behavior contract dipisahkan (di atas) |
| Shared file bentrok | ownership matrix + route/controller split (doc 03–05) |