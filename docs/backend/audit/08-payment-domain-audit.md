# B1 / 08 — Payment Domain Audit

Fase: **B1 (audit-only)**. Tidak ada Midtrans SDK yang dipasang, tidak ada server key diminta, tidak ada transaksi sandbox, tidak ada endpoint pembayaran.

PIC domain: **Ghazy** — `UC-11, UC-12, UC-13, UC-14, UC-15, UC-16` (docs/prompts/p1.md §7, working tree).

---

## 1. Ringkasan

Domain pembayaran **sepenuhnya simulasi browser**. Tidak ada pembuatan pesanan di server, tidak ada perhitungan harga di server, tidak ada gateway, tidak ada penyimpanan status. Halaman keranjang berisi **2 item hardcode** dan total dihitung dari atribut `data-price` di DOM.

| Fakta | Nilai | Bukti |
|---|---|---|
| Jumlah item keranjang | 2 artikel statis (`Rp 45.000` + `Rp 58.000` = `Rp 103.000`) | `resources/views/buyer/checkout/cart.blade.php:99,127` |
| Total | Dihitung ulang di browser dari `data-price` | `resources/js/ikapi/p6/checkout/cart.js:9,36-49` |
| Biaya layanan | Teks statis “Gratis” | `resources/views/buyer/checkout/cart.blade.php:169-170` |
| Order ID | Dibuat di browser: `IKP-20261116-<100-999 acak>` | `cart.js:110-119` |
| Metode pembayaran | 7 tombol: `qris` (GoPay/QRIS), `va-bca`, `va-mandiri`, `va-bni`, `va-bri`, `shopeepay`, `credit_card` | `cart.blade.php:274-338` |
| Status pembayaran | 4 subview modal: `berhasil`, `menunggu`, `gagal`, `kedaluwarsa` | `cart.blade.php:381,417,453,485`; `cart.js:224-237` |
| Countdown | Teks statis `Selesaikan dalam 23:59:58`, **tanpa logika** | `cart.blade.php:245`; `grep countdown cart.js` → kosong |
| Midtrans | Tidak ada dependency, tidak ada konfigurasi | `composer.json`, `package.json`, `config/services.php` (tidak ada entri); `grep -i midtrans` di app code hanya komentar/`id` modal |
| Persistensi status | Tidak ada. `cart.js` **0** pemakaian `localStorage` | `grep -c localStorage cart.js` → 0 |

---

## 2. Verifikasi fungsi yang disebut prompt

| Fungsi/elemen | Status | Lokasi & perilaku |
|---|---|---|
| `triggerDirectPaymentModal()` | **Ada** | `cart.js:110-155` — membuat order ID acak, mengisi daftar item overlay, menyinkronkan label order id, membuka `#snap-overlay`, reset ke subview pemilihan |
| `setDemoPaymentStatus(status)` | **Ada** | `cart.js:224-237` — menyembunyikan semua subview lalu menampilkan `status-berhasil`/`status-menunggu`/`status-gagal`/`status-kedaluwarsa`; **tidak** mengubah data apa pun |
| `selectPaymentMethod(code, name)` | **Ada** | `cart.js:212-221` — set label metode, toast, lalu `setTimeout(() => setDemoPaymentStatus('menunggu'), 400)` |
| `checkPaymentStatus()` | **Ada, no-op** | `cart.js:239-243` — hanya toast “Memeriksa status transaksi ke gateway…”, tidak memanggil apa pun |
| `closeSnapOverlay()` | Ada | `cart.js:157-163`; ditutup juga oleh Escape dan klik backdrop |
| `recalculateCart()` | Ada | `cart.js:36-68` — hanya menjumlahkan `data-price` item yang tersisa di DOM |
| `removeCartItem(id)` | Ada | `cart.js:70-84` — animasi + `element.remove()`, lalu recalculate; tidak ada state tersimpan |
| Handler global | Dipublikasi ke `window` agar bisa dipanggil `onclick` inline | `cart.js:255` (`Object.assign(window, {...})`) |

Catatan penting: fungsi-fungsi tersebut **masih ada** (tidak diasumsikan), tetapi semuanya murni presentasi. Tidak ada satu pun yang menulis data transaksi.

---

## 3. Alur transaksi aktual

```mermaid
flowchart TD
  A["Keranjang<br/>2 item hardcode di Blade<br/>data-price = 45000 + 58000"] -->|"tombol Lanjut ke Pembayaran<br/>onclick=triggerDirectPaymentModal()"| B["Order ID dibuat di browser<br/>IKP-20261116-###
"]
  B --> C["Overlay Snap tiruan<br/>#snap-overlay"]
  C -->|"pilih 1 dari 7 metode"| D["setTimeout 400ms<br/>setDemoPaymentStatus('menunggu')"]
  D --> E{"Sub-view status<br/>(berhasil / menunggu / gagal / kedaluwarsa)"}
  E -.->|"tidak ada"| F["Pembuatan order di server"]
  E -.->|"tidak ada"| G["Verifikasi pembayaran"]
  E -.->|"tidak ada"| H["Unlock perpustakaan"]
  E -.->|"tidak ada"| I["Riwayat pesanan / invoice / penjualan penerbit"]
  F & G & H & I --> J["TIDAK TERHUBUNG<br/>semua data tetap fixture statis"]
```

Status tiap tahap:

| Tahap | Kondisi | Bukti |
|---|---|---|
| Keranjang | Tersedia visual + kalkulasi DOM | `cart.blade.php`, `cart.js` |
| Checkout | Tidak ada halaman/route terpisah; semuanya di `/keranjang` | `routes/web.php` (tidak ada route `cart.payment`) |
| Pemilihan metode | Visual + label; kode metode tidak dikirim ke mana pun | `cart.js:212-221` |
| Simulasi pembayaran | 4 state visual | `cart.js:224-237` |
| Status pembayaran | Hanya state di DOM, hilang saat refresh | — |
| Status pesanan | Terpisah: dibaca dari fixture `orders-p6.json` saat halaman dimuat | `BuyerPagesController@orders`; `orders/index.js:70-80` |
| Perpustakaan | Terpisah: atribut statis `data-purchased` di Blade | `library/index.blade.php` (1 `reading`, 2 `unread`, 1 `wishlist`) |
| Invoice | Halaman statis dari fixture | `PublisherController@invoice`; `publisher/invoice.blade.php` |
| Penjualan/pendapatan penerbit | Fixture `publisher.json`; aksi di memori | `p8/finance.js` (0 localStorage) |

Tidak ada keterhubungan antara “pembayaran berhasil” dan perubahan apa pun. Klik status berhasil hanya menampilkan subview.

---

## 4. Checklist perilaku pembayaran yang diminta prompt

| Item yang dicari | Ada? | Bukti |
|---|---|---|
| Client-generated order ID | ✅ | `cart.js:119` |
| Client-side total calculation | ✅ | `cart.js:36-49` |
| Hardcoded payment amount | ✅ | `cart.blade.php:99,127,233` (`Rp 103.000`) |
| Simulated payment method | ✅ | 7 tombol, `cart.blade.php:274-338` |
| Fake Snap modal | ✅ | `#snap-overlay` (`cart.blade.php:215`) + 4 subview status |
| Simulated payment status | ✅ | `setDemoPaymentStatus` (`cart.js:224`) |
| Simulated transaction expiration | ⚠️ visual saja | teks `23:59:58` statis, tidak ada timer |
| Payment status check | ⚠️ no-op | `checkPaymentStatus` hanya toast |
| Browser-controlled purchase completion | ✅ | seluruh transisi state di browser |
| Library unlock | ❌ | tidak ada kode; perpustakaan statis |
| Order history mutation | ❌ | riwayat dari fixture read-only |
| Publisher earnings mutation | ❌ | `finance.js` hanya state memori; refresh hilang |
| Existing Midtrans dependency | ❌ | tidak ada di `composer.json`/`package.json` |
| Existing Midtrans configuration | ❌ | tidak ada di `config/services.php`/`.env.example` |

---

## 5. Kebutuhan integrasi (proposed requirements → fase)

Ini **usulan** berdasarkan temuan, bukan requirement resmi. Seluruh implementasi milik PIC Ghazy setelah fondasi tersedia.

| Kebutuhan | Alasan (bukti) | Fase penyedia |
|---|---|---|
| Perhitungan harga di server | Harga & total hari ini dari atribut DOM (`data-price`), bisa diubah user | B2 (schema) + Ghazy (logic) |
| Identitas pesanan dibuat server | Order ID hari ini `Math.random()` di browser | B2/B4/B5 + Ghazy |
| Snapshot item pesanan (judul, harga saat beli) | Fixture pesanan menyimpan `books[]` dengan harga sendiri | B2 |
| Entitas payment attempt (metode, status, waktu, referensi) | Tidak ada penyimpanan status sama sekali | B2/B5 |
| Ketersediaan metode pembayaran (aktif/nonaktif) | 7 metode hardcode di markup | B2 + Ghazy |
| Batas waktu pembayaran | Hanya teks statis | B2 + Ghazy |
| Pembuatan transaksi Midtrans (Snap/server) | Belum ada; keputusan resmi ditunda ke fase implementasi | Ghazy (setelah B3 kontrak) |
| Penanganan notifikasi (webhook) & verifikasi status | Tidak ada | Ghazy |
| Sinkronisasi status pembayaran ↔ status pesanan | Dua sumber terpisah (`cart.js` vs `orders-p6.json`) | B2 kontrak + Ghazy |
| Pencegahan duplikasi pembayaran & idempotency | Tidak ada | B2/B3 |
| Konsistensi transaksi (DB transaction) | Tidak ada akses DB | B3 + Ghazy |
| Validasi ownership (pesanan milik user) | Route publik | B7 |
| Akses buku setelah pembayaran | Perpustakaan statis | B2 (schema) + B7 (policy) + Devina/Falih |
| Invoice dari data pesanan | Invoice hari ini sheet statis | B2 + Devina |
| Data penjualan penerbit | Fixture | B2 + Dimas |
| Refund/pembatalan | Tidak ditemukan requirement di repo | **Open question** (lihat doc 13) |

---

## 6. Dampak transisi frontend

**Dipertahankan (UI/UX, copy, markup):**

- Halaman `/keranjang` beserta ringkasan, modal overlay, drawer detail, accordion VA, dan 4 subview status: `#status-berhasil`, `#status-menunggu`, `#status-gagal`, `#status-kedaluwarsa`, `#snap-selection-view`, `#snap-order-id-label`, `#snap-total-display`, `#order-details-items-list`, `#order-details-total`.
- 7 tombol metode dengan label Indonesia.
- Toast + validasi keranjang kosong.
- Struktur halaman pesanan/penerbitan status (`success/pending/failed/expired` + `statusLabel`).

**Harus diganti saat backend aktif:**

- `triggerDirectPaymentModal()` tidak boleh lagi membuat order ID sendiri.
- `recalculateCart()` tidak boleh menjadi sumber kebenaran total.
- `setDemoPaymentStatus()` harus diganti status dari server (bukan `setTimeout`).
- `checkPaymentStatus()` harus memanggil endpoint status yang memverifikasi ke gateway.
- Teks countdown statis harus menjadi penghitung sungguhan yang berasal dari `expires_at`.

Overlay `#snap-overlay` adalah **interface gateway tiruan** (meniru Snap). Apakah nanti memakai Snap resmi (popup) atau pendekatan lain ditentukan di fase implementasi pembayaran; B1 tidak memutuskan.

---

## 7. Dependency domain pembayaran ke domain lain

| Konsumen | Butuh dari pembayaran | Status hari ini | Risiko |
|---|---|---|---|
| Perpustakaan (Devina) | Hak baca per buku setelah pembayaran sukses | Statis `data-purchased` | Blocking — tanpa kontrak status, library tidak bisa benar |
| Riwayat pesanan (Aprila) | Daftar pesanan + status | Fixture read-only | Blocking |
| Invoice (Devina) | Nomor pesanan, item, total | Sheet statis | Blocking |
| Penjualan & pendapatan penerbit (Dimas) | Transaksi sukses per penerbit | Fixture | Blocking |
| Pencairan (Dimas → Lydia → Aprila) | Saldo dari transaksi | Fixture + state memori | Blocking |
| Monitoring admin (Lydia) | Statistik transaksi | Fixture | Non-blocking awal |
| Katalog (Vayola) | Harga & ketersediaan | Fixture | Rendah |

Kesimpulan: pembayaran adalah **domain paling upstream** setelah identity. Tanpa kontrak status pesanan/pembayaran, minimal 5 PIC lain tertahan. Detail ada di `09-cross-domain-dependencies.md`.

---

## 8. Pertanyaan terbuka (untuk Ghazy + pemilik produk)

1. Batas waktu pembayaran berapa lama (UI menampilkan 23:59:58 — apakah 24 jam)?
2. Apakah pembayaran bisa dicoba ulang setelah `gagal`/`kedaluwarsa`?
3. Apakah ada biaya layanan (UI menulis “Gratis”) dan potongan penerbit?
4. Apakah pembelian ulang buku yang sama diizinkan/ditolak?
5. Status pesanan mana yang memicu hak baca: `pending`/`success`?
6. Apakah refund/pembatalan dibutuhkan (tidak ditemukan di repo)?
7. Apakah Snap resmi diwajibkan, atau overlay kustom dipertahankan dengan backend sendiri?