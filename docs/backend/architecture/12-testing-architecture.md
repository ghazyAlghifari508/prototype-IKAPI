# B3 / 12 — Testing Architecture

Design-only. Memakai Pest + Laravel test yang sudah ada; **tidak menambah framework**.

---

## 1. Kategori test

| Kategori | Lokasi | Contoh | Penanggung jawab |
|---|---|---|---|
| Unit | `tests/Unit` | perhitungan total, mapping status, aturan fee/discount | PIC domain |
| Feature | `tests/Feature` | request, auth, authorization, CRUD, transaksi | PIC domain |
| Integration | `tests/Feature/Integration` | C-12 memanggil C-13/C-17, webhook → fulfillment | Ghazy/Devina/Dimas |
| Contract | `tests/Feature/Contracts` | provider memenuhi input/output kontrak untuk consumer | provider + consumer |
| Browser QA | manual/Playwright existing (bukan B3) | UI tetap sesuai prototype | PIC + B12 |

Konvensi: satu file per kontrak/perilaku; nama deskriptif; data via factory (B8), bukan hardcode.

---

## 2. Skenario lintas domain wajib (dari B3 §28.2, disesuaikan B2)

| # | Skenario | Expected |
|---|---|---|
| 1 | Guest checkout | 401/redirect; tidak ada order |
| 2 | Buyer membaca order buyer lain | 404/403; tidak ada data |
| 3 | Checkout memakai harga payload browser | ditolak; harga server dipakai |
| 4 | Cart item tidak available | `409 invalid_items`; tidak ada order |
| 5 | Payment pending | tidak ada entitlement/earning |
| 6 | Verified payment sukses | order paid + entitlement + earning, tepat sekali |
| 7 | Callback duplikat | tidak ada efek ganda |
| 8 | Callback nominal tidak cocok | rejected; tidak ada efek |
| 9 | Finalize diulang | idempoten |
| 10 | Publisher melihat penjualan penerbit lain | 403/404 |
| 11 | Reader tanpa entitlement | 403; aset tidak dapat diakses |
| 12 | Withdrawal > saldo | 409; tidak ada reservasi |
| 13 | Dua withdrawal bersamaan | total ≤ saldo |
| 14 | Complete withdrawal dua kali | efek sekali |
| 15 | Take down buku | hilang dari katalog publik; entitlement tetap |
| 16 | Ulasan tanpa pembelian | ditolak |
| 17 | Ulasan ganda | 409 |
| 18 | Non-admin akses admin route | 403/redirect |
| 19 | Akun inactive akses route | 403/redirect |
| 20 | Pembayaran browser "success" tanpa webhook | tidak memberi entitlement |

---

## 3. Contract test matrix

| Contract | Provider | Consumer | Success | Failure | Security | Fase test |
|---|---|---|---|---|---|---|
| C-01 | Fadli | semua | identitas benar | session invalid | inactive ditolak | B6/B7 |
| C-02 | Fadli | — | update profil | validasi | ownership | PIC |
| C-03 | Dimas/Devina | D4/D10 | approve/reject + history | transisi salah | non-admin | PIC |
| C-04 | Vayola | D5/D6/D8 | daftar/detail | tidak ada | unpublished tidak tampil | PIC |
| C-05 | Dimas | — | CRUD buku | validasi | bukan pemilik | PIC |
| C-06 | Lydia | C-04 | take down | transisi | non-admin | PIC |
| C-07 | Falih | D6 | add/remove | buku invalid | cart orang lain | PIC |
| C-08 | Falih | Ghazy | item+harga server | empty/invalid | cart lain | PIC |
| C-09 | Ghazy | D7/D8/D10 | order+snapshot | invalid/price changed | guest/akun inactive | PIC |
| C-10 | Ghazy | — | attempt pending | gateway error | order orang lain | PIC |
| C-11 | Ghazy | C-12 | paid | dup/mismatch | signature | PIC |
| C-12 | Ghazy | D8/D10 | entitlement+earning | rollback | internal only | PIC/B12 |
| C-13 | Devina | Ghazy/Falih | grant/check/asset | tanpa entitlement | akses aset | PIC |
| C-14 | Falih | — | progress/bookmark | duplikat bookmark | tanpa entitlement | PIC |
| C-15 | Ghazy | Aprila/Devina | list/detail | 404 lain | IDOR | PIC |
| C-16 | Devina/Dimas | — | invoice paid | belum lunas | publisher lain | PIC |
| C-17 | Dimas | Ghazy | earning sekali | duplikat no-op | penerbit lain | PIC |
| C-18 | Dimas/Lydia | Aprila | request→complete | saldo/transisi | non-admin | PIC |
| C-19 | Falih | Vayola | ulasan | duplikat/range | tanpa entitlement | PIC |
| C-20 | Dimas | Falih | balasan | ganda | buku penerbit lain | PIC |
| C-21 | Lydia | — | hide/remove | sudah diputuskan | non-admin | PIC |
| C-22 | Lydia | Aprila | published list | draft 404 | non-admin mutasi | PIC |
| C-23 | unassigned | — | — | — | — | **deferred** |
| C-24 | Devina/Fadli | semua | status berubah | transisi salah | non-admin | B6/B7 |
| C-25 | Devina/Lydia | admin | audit tercatat | — | tidak ada data sensitif | B7/PIC |

---

## 4. Data & database test

| Aturan | Detail |
|---|---|
| DB test terpisah | `ikapi_marketplace_test` (sudah ada; `phpunit.xml` force mysql) |
| Tidak memakai DB development/production | — |
| Refresh state | `RefreshDatabase` per test **kecuali** test murni unit |
| Factory | B8 menyediakan factory semua model inti + state khusus (order paid, entitlement, earning available) |
| Fake gateway | dipakai test payment; tidak pernah production |
| Midtrans | tidak dipanggil dari test |
| Destructive ops | hanya di DB test terverifikasi |
| Seed | scenario B2 `11` (akun, buku, order 4 status, earning, withdrawal, laporan) |

`tests/Pest.php` saat ini **tidak** memasang trait DB (B1 `14` §5); B12 menambahkannya untuk suite Feature.

---

## 5. Cakupan minimum fondasi (B12)

- Semua kontrak `Final` punya ≥1 feature test happy + 1 failure/security sesuai matriks.
- Regression: 50 route existing tetap 200/redirect sesuai peran; tidak ada route mati baru.
- Test tidak bergantung pada urutan eksekusi atau data sisa.
- Contract C-23 tidak diuji (blocked); C-19 rating shape menyesuaikan keputusan D-11.

---

## 6. Batasan

Tidak ada test dijalankan pada B3. Tidak ada browser QA/visual regression pada B3. Jumlah cakupan akhir ditentukan B12; angka di sini adalah target arsitektur, bukan klaim hasil.