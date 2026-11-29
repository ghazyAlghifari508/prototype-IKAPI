# B3 / 09 — Error Handling & Response Conventions

Design-only. Memakai kemampuan Laravel existing (validation, exception handler, session flash). Tidak ada custom exception framework.

---

## 1. Blade (navigasi normal)

| Kondisi | Perilaku |
|---|---|
| Validasi gagal | redirect back + `$errors` (Laravel) + nilai lama |
| Sukses mutasi | redirect ke halaman relevan + `session('status')` |
| Belum login | redirect `route('login')` (middleware `auth`) |
| Akun nonaktif | redirect + pesan; atau 403 halaman (B7 memutuskan) |
| Tidak berhak (ownership) | **404** untuk resource milik orang lain (hindari kebocoran), **403** bila resource diketahui publik tetapi aksi terlarang |
| Resource tidak ada | 404 (view `errors/404` existing) |
| Konflik state (mis. sudah dibayar) | redirect + flash error; bukan exception mentah |
| Error server | 500 + halaman error; detail hanya di log |

Tidak ada stack trace/exception detail di UI production (`APP_DEBUG=false`).

---

## 2. JSON (interaksi AJAX terbatas)

Bentuk sukses: `{ "ok": true, "data": {...} }`
Bentuk gagal: `{ "ok": false, "code": "machine_code", "message": "Pesan Indonesia", "details": {...?} }`

| Kondisi | HTTP | `code` contoh |
|---|---|---|
| Belum login (JSON) | 401 | `unauthenticated` |
| Akun nonaktif | 403 | `account_inactive` |
| Bukan pemilik resource | 403/404 | `forbidden` / `not_found` |
| Resource tidak ditemukan | 404 | `not_found` |
| Validasi input | 422 | `validation_failed` (+ `details.errors`) |
| Konflik state bisnis | 409 | lihat katalog di §3 |
| Gateway tidak tersedia | 502 | `gateway_unavailable` |
| Rate limit | 429 | `too_many_requests` |
| Error tak terduga | 500 | `server_error` |

Jangan memaksa JSON pada form Blade biasa.

---

## 3. Katalog kode error domain

| Code | Domain | Arti | Sumber kontrak |
|---|---|---|---|
| `cart_empty` | Cart/Checkout | tidak ada item valid | C-08/C-09 |
| `invalid_items` | Checkout | item terpilih hilang/tidak tersedia | C-09 |
| `price_changed` | Checkout | harga server berubah sejak tampil | C-09 |
| `book_unavailable` | Cart/Checkout | buku tidak purchasable | C-04/C-07 |
| `already_owned` | Checkout | pembelian ulang ditolak (bila disetujui) | C-09 (D-17) |
| `order_not_payable` | Payment | order bukan awaiting/expired | C-10 |
| `invalid_method` | Payment | metode tidak didukung | C-10 |
| `gateway_unavailable` | Payment | timeout/5xx provider | C-10 |
| `payment_mismatch` | Payment | nominal/signature tidak cocok | C-11 |
| `invalid_transition` | Semua state | transisi status tidak sah | C-03/C-06/C-18 |
| `already_reviewed` | Review | ulasan sudah ada | C-19 |
| `no_entitlement` | Library/Reader | belum memiliki buku | C-13/C-14 |
| `already_replied` | Review | balasan sudah ada | C-20 |
| `already_handled` | Moderation | laporan sudah diputuskan | C-21 |
| `insufficient_balance` | Finance | saldo tidak cukup | C-18 |
| `below_minimum` | Finance | di bawah minimum (D-13) | C-18 |
| `bank_account_required` | Finance | rekening belum ada | C-18 |
| `asset_missing` | Library | file buku tidak ditemukan | C-13 |
| `not_member` | Community | belum anggota (provisional) | C-23 |

Tidak perlu membuat exception class untuk setiap kode; cukup exception domain inti (`InvalidTransition`, `PaymentMismatch`, `InsufficientBalance`) dan pesan validasi Laravel.

---

## 4. Logging

| Wajib dicatat | Level | Catatan |
|---|---|---|
| Signature/notification invalid | warning | sertakan `merchant_reference`, **tanpa** server key/payload mentah |
| Nominal mismatch | error | nominal server vs provider |
| Finalization failure | error | payment id, exception |
| Rekonsiliasi | info | hasil sinkronisasi |
| Withdrawal state transition | info | aktor + alasan (audit juga di DB) |
| Authorization failure pada aksi sensitif | warning | user id + route |
| Error tak terduga | error | stack trace di log (bukan UI) |

**Dilarang dicatat:** password, token sesi, Midtrans server key, nomor rekening penuh, CVV/PIN, payload gateway penuh tanpa redaksi.

---

## 5. Pesan pengguna

- Bahasa Indonesia, singkat, tanpa istilah internal (`409`, `C-12`, nama tabel).
- Contoh: “Keranjang Anda masih kosong.” / “Harga buku berubah, silakan periksa kembali pesanan.” / “Pembayaran belum dapat diproses, coba lagi.”
- Error validasi menempel pada field, bukan banner generik (mengikuti gaya UI existing).

---

## 6. Batasan

- Kode error di atas adalah kontrak; implementasinya di PIC.
- Belum ada rate limiting konkret (B7).
- Format JSON mengikuti pola existing `{ok,...}`? **Tidak** — existing frontend belum punya pola JSON; B9 menetapkan helper agar konsisten (B3 §23.6).