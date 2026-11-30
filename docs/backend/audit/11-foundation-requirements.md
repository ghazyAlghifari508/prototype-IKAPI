# B1 / 11 — Shared Backend Foundation Requirements

Fase: **B1 (audit-only)**. Dokumen ini mengekstrak **apa yang harus tersedia sebelum 8 PIC bekerja paralel** — bukan mendesainnya.

Prinsip: sediakan fondasi minimum yang membuka jalur paralel, jangan menyelesaikan aplikasi. Setiap baris punya bukti dari audit lain (doc 06–10, 12, 13).

---

## 1. Category A — Mandatory shared foundation

Harus selesai sebelum parallel development dimulai.

| Requirement | Category | Supporting evidence | Required by PIC | Blocking priority | Target phase |
|---|---|---|---|---|---|
| Skema database identity: akun + profil per peran (pembeli, penerbit, admin) + status akun | A | ERD (`AKUN_LOGIN` 1:1 profil); UC-01/28/39; `06-database-foundation-audit.md` §6 | **Semua** | **P0** | B2 (desain) → B4 (migration) |
| Skema katalog: buku, kategori, harga/diskon, status terbit | A | UC-04/06/32/33/41; `books.json` 27 baris; ERD `BUKU` kurang kolom harga | Vayola, Dimas, Lydia | **P0** | B2 → B4 |
| Skema transaksi: order, order item (snapshot harga), payment attempt, status | A | UC-11–16, 17, 34, 43; `cart.js`; ERD tanpa tabel pembayaran/percobaan | Ghazy, Aprila, Devina, Dimas | **P0** | B2 → B4 |
| Skema kepemilikan baca (library) + bookmark/posisi baca | A | UC-18/19/23/24; ERD `BOOKMARK`→`DETAIL_ORDER` | Devina, Falih, Aprila | **P0** | B2 → B4 |
| Skema ulasan + balasan penerbit + laporan/moderasi | A | UC-07/20/38/42; `ikapi_*_reports_demo` | Falih, Dimas, Lydia | **P0** | B2 → B4 |
| Skema penerbit: profil, rekening bank, pengajuan & keputusan verifikasi | A | UC-28/30/40; `publisher.json` `SAVED_BANK`; `publisher-status.js` | Dimas, Devina, Fadli | **P0** | B2 → B4 |
| Skema pencairan: pengajuan, status, bukti transfer | A | UC-36/44/45/37; **tidak ada di ERD**; `finance.js`/`payouts.js` | Dimas, Lydia, Aprila | **P0** | B2 → B4 |
| Skema agenda/berita (event, jadwal, artikel) | A | UC-25/46; ERD `EVENT`/`JADWAL_EVENT`; artikel tidak ada di ERD | Lydia, Aprila | P1 | B2 → B4 |
| Skema komunitas (setelah pemilik ditetapkan) | A | G-01; 5 view + 6 key storage; ERD hanya `KOMUNITAS`/`ANGGOTA_KOMUNITAS` | **tanpa PIC** → Lydia? | **P0 untuk keputusan** | B2 |
| Shared Eloquent models + relasi inti + casts | A | `app/Models/User.php` (satu-satunya model, tanpa relasi) | Semua | **P0** | B5 |
| Enum/konstanta status (order, payment, publisher, akun, withdrawal, moderasi, buku) | A | `09-cross-domain-dependencies.md`; status tersebar di JS string | Ghazy, Devina, Dimas, Lydia | **P0** | B5 |
| Auth foundation: guard `web`, login/register/verify/reset, hashing, CSRF, session | A | `07-auth-and-access-audit.md` §6; `config/auth.php` siap | Fadli (utama), semua | **P0** | B6 |
| Authorization: role + status + ownership policy | A | R-02/R-03/R-04/R-11; guard demo hanya di `demo/session.js` | Semua | **P0** | B7 |
| Seeder & factory development (akun per role, buku, order contoh tiap status, pencairan, komunitas) | A | `DatabaseSeeder` kosong; `14-development-readiness.md` §3 langkah 5–6 | Semua | **P0** | B8 |
| Kontrak integrasi: route per domain, bentuk payload, transisi status, aturan ownership | A | `10-shared-file-conflict-risks.md`; cart/payment satu file | Semua | **P0** | B3 |
| Strategi file privat (e-book, cover, bukti transfer) + URL bertoken | A | G-22; R-10; UC-32/45 | Dimas, Falih, Lydia | **P0** | B2/B3 |
| Dokumentasi environment lokal (PHP/Node/MySQL, `.env`, migrate, seed, akun dev) | A | `14-development-readiness.md` §4/§7; README kadaluwarsa | Semua | P1 | B10 |
| Panduan PIC & agent + aturan kepemilikan domain/file | A | tidak ada `AGENTS.md`; `10` collision matrix | Semua | P1 | B11 |
| Base testing (refresh database, factory, smoke route, test DB) | A | `tests/Pest.php` tanpa DB trait; 2 test contoh | Semua | P1 | B12 |
| Strategi transisi fixture → DB (urutan, sumber data, kompatibilitas JSON) | A | `05-demo-state-inventory.md` §6; `Fixtures.php` | Semua | P1 | B9 |

---

## 2. Category B — Shared but evolving

Boleh menyusul; tidak memblokir mulai paralel.

| Requirement | Category | Supporting evidence | Required by PIC | Blocking priority | Target phase |
|---|---|---|---|---|---|
| Query scope domain (buku terbit, order milik user, saldo penerbit) | B | `09` (consumer-provider), `10` | Devina, Ghazy, Dimas | P2 | B5 lanjutan |
| Konvensi error handling & validasi (pesan Indonesia) | B | semua form tanpa validasi server | Semua | P2 | B3 |
| Konvensi logging & audit trail admin | B | UC-40 “catat log tindakan admin”; tidak ada model audit | Devina, Lydia | P2 | B3/B5 |
| Utility test lintas domain (fixture transaksi, factory state) | B | B12 | Semua | P2 | B12 |
| Helper uang/tanggal (format Rupiah, WIB) | B | `formatRupiah` diduplikasi di ≳20 modul | Semua | P3 | B9 |
| Helper identitas UI (`syncGlobalIdentity` diduplikasi 5×) | B | `05` §5 S7 | Fadli, Aprila, Devina, Falih | P3 | B9 |
| Konvensi pagination/filter/sort | B | tabel admin/penerbit | Lydia, Dimas, Aprila | P3 | B3 |
| Konvensi queue/scheduler (pengingat bayar, expire order) | B | BR-18/BR-19; `QUEUE_CONNECTION=sync` | Ghazy | P2 | B3 |
| Tambahan fixture/seeder per domain | B | B8 | Semua | P2 | B8 |

---

## 3. Category C — Feature-specific (tetap milik PIC)

| Requirement | Category | Supporting evidence | Required by PIC | Blocking priority | Target phase |
|---|---|---|---|---|---|
| Integrasi Midtrans (Snap/notification/verifikasi signature) | C | UC-13; G-23; proposal | Ghazy | setelah B3+B6 | PIC (pasca fondasi) |
| Logic checkout, perhitungan total, order create, status machine | C | UC-11–16; `cart.js` | Ghazy | setelah B5 | PIC |
| CRUD keranjang + add-to-cart nyata | C | UC-09/10; G-08 | Falih | setelah B5 | PIC |
| CRUD buku + upload PDF/cover + diskon | C | UC-32/33 | Dimas | setelah B5/B3 | PIC |
| Ulasan (bentuk final menunggu G-06) + filter kata | C | UC-07/20 | Falih | setelah keputusan | PIC |
| Integrasi perpustakaan & lisensi | C | UC-18/23 | Devina | setelah B5/B7 | PIC |
| Invoice (render + PDF) | C | UC-22/35 | Devina, Dimas | setelah B5 | PIC |
| Reader progress & bookmark | C | UC-18/19 | Falih | setelah B5 | PIC |
| Dashboard & laporan penjualan penerbit | C | UC-31/34 | Dimas | setelah B5 | PIC |
| Pengajuan & pemrosesan pencairan | C | UC-36/44/45 | Dimas, Lydia | setelah B5 | PIC |
| Moderasi ulasan, katalog, diskusi | C | UC-41/42 | Lydia | setelah B5/B7 | PIC |
| Verifikasi penerbit & status akun | C | UC-40 | Devina | setelah B5/B7 | PIC |
| Agenda/berita admin + pendaftaran event | C | UC-46, BR-43 | Lydia | setelah keputusan | PIC |
| Chatbot (rule-based vs eksternal) | C | UC-26; G-10 | Fadli | setelah keputusan | PIC |
| Komunitas (setelah pemilik ditetapkan) | C | G-01 | TBD | setelah keputusan | PIC |

---

## 4. Yang sengaja **tidak** dimasukkan fondasi

- Tabel/kolom final, enum final, strategi FK/cascade, indexing → **B2**.
- Implementasi Midtrans, webhook, sandbox → **PIC Ghazy** setelah kontrak B3.
- UI redesign, pemisahan partial cart/payment → **B3/B9** (keputusan arsitektur frontend).
- Penghapusan `localStorage` → setelah pengganti backend siap (doc 05 §6).
- Perbaikan README dan onboarding script → **B10**.
- Docker/CI baru → tidak diperlukan; CI yang ada sudah memadai sebagai gate (doc 14 §5).

---

## 5. Prioritas minimum agar 8 PIC bisa mulai

Urutan yang memberi dampak terbesar:

1. **B2 + B4**: identity, katalog, order/payment, library, review, publisher, withdrawal.
2. **B5**: model + relasi + enum.
3. **B6 + B7**: auth, role, ownership.
4. **B8**: seeder/factory akun & data contoh.
5. **B3**: kontrak route/payload/status + pemisahan cart↔payment.
6. **B9–B12**: transisi frontend, DX, panduan, testing.

Setelah 1–5 selesai, Ghazy, Devina, Dimas, Aprila, Falih dapat bekerja paralel tanpa saling menunggu; Vayola/Lydia dapat mulai dari katalog & moderasi; Fadli menjadi penyedia identity.

---

## 6. Catatan anti-overengineering

- Tidak perlu repository/service layer baru untuk seluruh domain; Eloquent + controller per domain cukup (lihat `10` rekomendasi pemisahan controller).
- Tidak perlu microservice, Docker, atau API terpisah — constraint B1 §3.5 melarang framework tambahan tanpa requirement.
- Tidak perlu membuat tabel untuk entitas tanpa bukti kebutuhan (mis. `PENULIS`, `PUSAT_BANTUAN_PEMBELIAN`) sampai B2 memutuskan (G-17).