# B3 / 14 — Architecture Decisions & Gaps

Design-only. Status: `Confirmed`, `Proposed`, `Provisional`, `Requires approval`, `Deferred`, `Blocked`.

---

## 1. Decision register

| ID | Topic | Options considered | Selected/proposed | Rationale | Evidence | Impacted PIC | Status |
|---|---|---|---|---|---|---|---|
| A-01 | Gaya arsitektur | layered penuh / modular monolith / microservices | **Modular monolith Laravel** | Ukuran proyek & kemampuan tim; risiko konflik di file, bukan abstraksi | B1 `04`, `11`, `14` | Semua | Confirmed |
| A-02 | Service layer | semua domain / hanya alur kritis | **7 service/action** (checkout, payment ×2, fulfillment, entitlement, earnings, withdrawal) + interface `PaymentGateway`, fake gateway, dan audit helper | Hindari overengineering | B3 `01` | Semua | Confirmed |
| A-03 | Controller per domain | tetap 5 controller / pecah | **Pecah bertahap** | `BuyerPagesController` 11 method 5 PIC | B1 `10` | Semua | Proposed |
| A-04 | Route files | satu `web.php` / per domain | **Per domain di B9**, `web.php` jadi include | 50 route satu file | B1 `10` | Semua | Proposed |
| A-05 | URL & nama route | ubah / pertahankan | **Pertahankan** | 78 view + JS bergantung nama | B1 `04` | Semua | Confirmed |
| A-06 | Interface PHP | banyak interface / minimal | **Hanya `PaymentGateway`** | Satu-satunya titik swap fake↔nyata | B3 `16` | Ghazy, B12 | Proposed |
| A-07 | Finalisasi pembayaran | tersebar di controller / satu coordinator | **C-12 `FinalizeVerifiedPayment`** | Cegah dua implementasi entitlement/earning | B2 `08`; B1 `08` | Ghazy, Devina, Dimas | Proposed |
| A-08 | Sumber entitlement | library + entitlement terpisah / satu | **C-13 (Devina)** | B2 D-07 | B2 `03` | Devina, Falih, Ghazy | Confirmed |
| A-09 | Sumber earning | dihitung on-the-fly / baris per item | **C-17A (Dimas)** | Unique order_item mencegah ganda | B2 D-09 | Dimas, Ghazy | Confirmed |
| A-10 | Pencairan | dua state machine / satu | **C-18 tunggal** | Hindari status bertentangan | B2 `07` §7 | Dimas, Lydia | Confirmed |
| A-11 | Invoice | tabel invoice / derive | **C-16 derive** | B2 D-08 | B2 §16 | Devina, Dimas | Confirmed |
| A-12 | API style | REST penuh / Blade + JSON terbatas | **Blade + JSON terbatas** | Halaman server-rendered existing | B1 `04` | Semua | Confirmed |
| A-13 | Webhook | di route web+session / endpoint terpisah | **`POST /webhooks/midtrans`**, CSRF khusus | Keamanan & idempotency | B3 `04` §5 | Ghazy | Proposed |
| A-14 | Idempotency checkout | tanpa key / key sesi / kolom DB | **Key wajib** (penyimpanan: change proposal CP-01) | Double submit nyata | B3 `15.3` | Ghazy | Proposed |
| A-15 | Async processing | semua async / hanya sekunder | **Sinkron untuk invariant; queue untuk email** | Tanpa recovery jangan async kritis | B3 `08` | Ghazy, Fadli | Proposed |
| A-16 | Data server→Blade | API global / `@json` sementara | **`@json` existing tetap, dipensiunkan per fitur (B9)** | Minim perubahan UI | B1 `05` | Semua | Confirmed (sementara) |
| A-17 | Komunitas | beri PIC / tunda | **Tunda (unassigned)** | B1 G-01 | B1 `12` | — | **Blocked** |
| A-18 | Branch `develop` | buat sekarang / PR langsung ke main | **Diusulkan dibuat setelah fondasi** | 8 PIC butuh integrasi bertahap | B3 `11` | Semua | Requires approval |
| A-19 | Branch protection & review | bebas / PR + review | **PR + ≥1 review** | Cegah perubahan shared tanpa review | `.github/CODEOWNERS` | Semua | Proposed |
| A-20 | Fake gateway | dev & prod / dev-test saja | **Dev/test saja + env guard** | Bukan bypass pembayaran | B3 `16.3` | Ghazy | Confirmed |
| A-21 | Audit admin | opsional / wajib | **Wajib untuk aksi admin** | UC-40/41/44 | B2 `03` | Devina, Lydia | Proposed |
| A-22 | Efek status akun | abaikan / blokir | **Blokir akses** (rekomendasi) | UC-40 | B1 G-26 | Fadli, Devina | Requires approval |
| A-23 | Bentuk rating | 1 / 4 dimensi / keduanya | **1 rating** (sementara) | UI existing | B2 D-11 | Falih | Requires approval |
| A-24 | Fee/minimum/bukti | tetapkan now / tunda | **Tunda nilai** | Tidak ada keputusan resmi | B2 D-12..D-14 | Ghazy, Dimas, Lydia | Requires approval |
| A-25 | Model role | satu / multi | **Satu role** (asumsi) | ERD 1:1; frontend role tunggal | B2 D-01 | Semua | Provisional |

---

## 2. Change proposal (schema gap ditemukan saat B3)

| ID | Gap | Temuan | Opsi | Rekomendasi | Status |
|---|---|---|---|---|---|
| CP-01 | Idempotency checkout | B2 tidak punya kolom/tabel key; C-09 mewajibkan key | (a) session-only; (b) kolom `orders.idempotency_key` + unique `(buyer_user_id,idempotency_key)` | (b) additive di B4 | Requires approval (B4) |
| CP-02 | Nomor invoice | C-16 memakai `orders.reference`; tidak ada nomor invoice legal | (a) tetap reference; (b) tambah `invoice_number` | (a) sampai ada requirement | Confirmed |
| CP-03 | Ownership komunitas | 4 tabel provisional | (a) tunjuk PIC; (b) keluarkan dari scope | (a) | **Blocked** |
| CP-04 | Rating 4 dimensi | UC-20 vs UI | (a) tambah 4 kolom nullable; (b) tetap 1 | (a) **hanya bila** disetujui | Requires approval |
| CP-05 | Event registration | UI punya tombol, tanpa UC | (a) tabel `event_registrations`; (b) hapus tombol | (a) bila disetujui | Deferred |
| CP-06 | Book view history | UC-27 vs fitur dihapus | (a) tabel; (b) nyatakan tidak berlaku | (b) | Deferred |
| CP-07 | Email notifikasi | 3 key mailer di `.env.example`, tanpa class | (a) tabel+queue; (b) queue mail Laravel | (b) tanpa tabel | Deferred (B6) |
| CP-08 | Multi-role | ERD 1:1 vs tidak ada pernyataan | (a) `users.role`; (b) `roles`+pivot | (a) | Requires approval |
| CP-09 | Pengunggah bukti transfer | UC-45 (admin) vs UI (penerbit) | (a) admin; (b) penerbit | Butuh keputusan | Requires approval |
| CP-10 | Nilai fee | 0% / 10% / lain | — | Tunggu keputusan | Requires approval |
| CP-11 | Kapan earning available | langsung / jeda | — | Tunggu keputusan | Requires approval |
| CP-12 | Refund/revocation | ada / tidak | — | Tunggu keputusan | Requires approval |

---

## 3. Unresolved & dampak ke kontrak

| Item | Kontrak terdampak | Dampak | Blocker? |
|---|---|---|---|
| Komunitas tanpa PIC | C-23 | Tidak bisa diimplementasi | **Ya (domain)** |
| Rating 4 dimensi | C-19 | Kolom rating bisa berubah | Ya (schema reviews) |
| Fee/minimum/pengunggah bukti | C-17, C-18 | Nilai/aktor, bukan struktur | Tidak untuk kontrak inti |
| Status akun → login | C-01, C-24 | Policy B6/B7 | Ya untuk B6 |
| Multi-role | C-01 | Struktur identity | Ya bila ditolak |
| Idempotency checkout | C-09 | Perlu kolom/tabel | Tidak (dapat sesi dulu) |
| Riwayat dilihat/event registration | — | Tabel deferred | Tidak |
| Verifikasi buku pra-terbit | C-05/C-06 | Belum ada status terpisah | Tidak |

---

## 4. Yang tidak diubah dari B1/B2

- Pembagian PIC resmi (46 UC) tetap.
- Nama tabel/kolom/status mengikuti B2; tidak ada kontrak yang memakai nama berbeda.
- Schema B2 tidak diubah oleh B3; CP-01/CP-04 adalah **usulan** yang menunggu persetujuan sebelum B4.
- Tidak ada domain baru ditambahkan kepada PIC mana pun.

---

## 5. Konsistensi yang diverifikasi

| Cek | Hasil |
|---|---|
| Nama entitas kontrak vs B2 | Cocok (users, books, orders, payments, entitlements, earnings, withdrawals, dst.) |
| Nilai status kontrak vs B2 state machine | Cocok (`awaiting_payment|paid|cancelled|expired`; `pending|paid|failed|expired|cancelled`; `requested|under_review|approved|rejected|completed`) |
| Uang | Semua kontrak memakai integer rupiah |
| Ownership | Semua mutasi kritis punya satu provider |
| Siklus dependency | Tidak ada siklus service |