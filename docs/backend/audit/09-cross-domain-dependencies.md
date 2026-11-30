# B1 / 09 — Cross-Domain Dependencies

Fase: **B1 (audit-only)**. Dokumen ini memetakan siapa menyediakan data dan siapa mengonsumsinya, berdasarkan pembagian PIC resmi (`docs/prompts/p1.md` §7, working tree) dan implementasi aktual.

Definisi individual UC-01..UC-46 sedang diinventarisasi di `03-use-case-mapping.md`; dokumen ini memakai **scope PIC** resmi, bukan menebak isi UC.

| PIC | UC resmi | Scope resmi |
|---|---|---|
| Fadli | UC-01, 02, 03, 26, 28, 29 | Registrasi, login, lupa password, pengelolaan profil pembeli |
| Ghazy | UC-11, 12, 13, 14, 15, 16 | Checkout, metode pembayaran, Midtrans, total, batas waktu, status pembayaran, status pesanan |
| Falih | UC-07, 09, 10, 18, 19, 20 | Komentar & ulasan, keranjang, e-reader, bookmark, ulasan & evaluasi |
| Dimas | UC-30, 31, 32, 35, 36, 38 | Profil & rekening penerbit, dashboard, kelola buku, laporan penjualan, pengajuan pencairan, balasan ulasan |
| Devina | UC-22, 23, 39, 40, 41 | Invoice, perpustakaan pribadi, login administrator, verifikasi penerbit, status keaktifan pengguna |
| Lydia | UC-42, 43, 44, 45, 46 | Katalog global, agenda, berita literasi, moderasi komentar, proses pencairan dana |
| Vayola | UC-04, 05, 06, 08, 21, 27 | Katalog, pencarian buku, detail buku, preview, filter kategori, riwayat dilihat |
| Aprila | UC-17, 24, 25, 33, 34, 37 | Riwayat pembelian, pencarian perpustakaan, agenda & berita, daftar produk, pesanan masuk, status pencairan |

---

## 1. Dependency graph (domain + PIC)

```mermaid
flowchart LR
  ID["Identity & Auth<br/>Fadli (UC-01..03,26,28,29)"]
  CAT["Katalog & Buku<br/>Vayola (04,05,06,08,21,27)<br/>Dimas (kelola buku)"]
  CART["Keranjang<br/>Falih (07,09,10)"]
  PAY["Checkout & Pembayaran<br/>Ghazy (11..16)"]
  LIB["Perpustakaan<br/>Devina (22,23)"]
  READ["Reader & Bookmark<br/>Falih (18,19,20)"]
  ORD["Riwayat Pesanan<br/>Aprila (17)"]
  INV["Invoice<br/>Devina (39?)"]
  SELL["Penjualan & Pendapatan<br/>Dimas (30..32,35,36,38)"]
  WDR["Pencairan Dana<br/>Dimas ajukan → Lydia proses → Aprila status"]
  REV["Ulasan & Komentar<br/>Falih → Dimas balas → Lydia moderasi"]
  ADM["Administrasi<br/>Devina (admin login, verifikasi), Lydia (katalog global, moderasi, pencairan)"]
  AGN["Agenda & Berita<br/>Lydia (43,44) → Aprila (33)"]
  COM["Komunitas Literasi<br/>tanpa PIC eksplisit"]
  MON["Monitoring Global<br/>Lydia"]

  ID --> CART
  ID --> PAY
  ID --> LIB
  ID --> REV
  ID --> ORD
  ID --> WDR
  ID --> ADM
  CAT --> CART
  CART --> PAY
  PAY --> ORD
  PAY --> LIB
  PAY --> SELL
  PAY --> INV
  LIB --> READ
  LIB --> ORD
  SELL --> WDR
  WDR --> ADM
  REV --> ADM
  COM --> ADM
  AGN --> ORD
  PAY --> MON
  SELL --> MON
```

Garis tebal = blocking kuat; garis tipis = konsumsi data ringan. Semua panah bertumpu pada **identity** dan **katalog**, karena keduanya belum ada di database.

---

## 2. Matriks dependency (format wajib)

Tipe: `SCHEMA_DEPENDENCY`, `IDENTITY_DEPENDENCY`, `DATA_DEPENDENCY`, `BUSINESS_LOGIC_DEPENDENCY`, `UI_DEPENDENCY`, `EXTERNAL_DEPENDENCY`, `INTEGRATION_DEPENDENCY`.

| Consumer feature | Consumer PIC | Required capability/data | Provider domain | Provider PIC | Dependency type | Blocking risk | Independent development strategy |
|---|---|---|---|---|---|---|---|
| Keranjang | Falih | Data buku (judul, harga, sampul) + identitas pembeli | Katalog (Vayola/Dimas) + Identity (Fadli) | Vayola, Dimas, Fadli | SCHEMA + IDENTITY + DATA | **Tinggi** — keranjang hari ini hanya DOM statis (`cart.blade.php:99,127`) | Schema buku diputuskan B2; PIC keranjang memakai model Book + factory dari B5/B8 |
| Checkout & pembayaran | Ghazy | Item keranjang, harga final dari server, identitas pembeli | Keranjang (Falih), Katalog, Identity | Falih, Vayola, Fadli | SCHEMA + DATA + BUSINESS_LOGIC | **Kritis** — total & order id dibuat browser (`cart.js:36-49,119`) | Kontrak order+item disepakati B3; Ghazy mulai dari fake cart fixture sampai cart nyata siap |
| Status pesanan | Ghazy | Order & payment attempt state | Pembayaran (dirinya) + Katalog | Ghazy, Vayola | SCHEMA + BUSINESS_LOGIC | Sedang | Ghazy memiliki tabel/status sendiri; PIC lain hanya membaca |
| Riwayat pembelian | Aprila | Daftar order milik user + status | Pesanan (Ghazy) | Ghazy | SCHEMA + DATA | **Tinggi** — hari ini fixture `orders-p6.json` | Baca lewat kontrak query/scope yang disepakati B3 |
| Riwayat pesanan (status pencairan) | Aprila | Status pencairan per pesanan/penerbit | Pencairan (Dimas/Lydia) | Dimas, Lydia | DATA | Sedang | Seeder pencairan lintas status (B8) untuk develop mandiri |
| Invoice | Devina | Snapshot order: nomor, item, total, penerbit | Pesanan (Ghazy) + Penerbit (Dimas) | Ghazy, Dimas | SCHEMA + DATA + UI | **Tinggi** — invoice hari ini satu sheet statis (`publisher/invoice.blade.php`) | Render dari kontrak order item; gunakan fixture order sampai order nyata ada |
| Perpustakaan pribadi | Devina | Kepemilikan buku per user (hasil pembayaran) | Pembayaran (Ghazy) + Katalog | Ghazy, Vayola | SCHEMA + BUSINESS_LOGIC | **Kritis** — `data-purchased` statis di Blade | Model ownership disepakati B2/B5; seeder memberikan akses contoh |
| Reader & bookmark | Falih | Kepemilikan buku + isi buku + posisi baca | Perpustakaan (Devina) + Katalog (file buku) | Devina, Dimas | SCHEMA + UI + DATA | **Tinggi** — reader publik, tanpa cek lisensi (`BuyerPagesController@reader`) | Reader tetap bisa dikembangkan dengan `data-purchased` sementara; policy di B7 |
| Pencarian perpustakaan | Aprila | Koleksi milik user | Perpustakaan (Devina) | Devina | DATA | Sedang | Query scope bersama dari B5 |
| Ulasan & komentar | Falih | Hak menulis ulasan (pembelian), data buku | Perpustakaan/Pesanan + Katalog | Devina/Ghazy, Vayola | SCHEMA + BUSINESS_LOGIC | Tinggi (syarat ulasan belum ditentukan) | Tentukan syarat di doc 13; seeder ulasan contoh |
| Balasan ulasan | Dimas | Data ulasan milik bukunya | Ulasan (Falih) | Falih | DATA + UI | Sedang | Foreign key ke review; fixture review dari seeder |
| Moderasi komentar/ulasan | Lydia | Data ulasan + laporan | Ulasan (Falih), Komunitas (tanpa PIC) | Falih | DATA + BUSINESS_LOGIC | Sedang | Status moderasi di schema review (B2) |
| Kelola buku penerbit | Dimas | Data buku + identitas penerbit | Katalog (Vayola/Lydia) + Identity | Vayola, Lydia, Fadli | SCHEMA + IDENTITY | **Tinggi** — `publisher.json` satu-satunya sumber | Model Book+Publisher disepakati B2/B5 |
| Katalog global & pengawasan | Lydia | Semua buku + status terbit | Kelola buku (Dimas) | Dimas | DATA + BUSINESS_LOGIC | Sedang | Status buku di schema; scope untuk admin |
| Katalog pembeli, detail, preview | Vayola | Buku terbit + kategori + harga | Kelola buku (Dimas/Lydia) | Dimas, Lydia | DATA + UI | Sedang (bisa jalan dari seeder) | Seeder buku realistis (B8) |
| Riwayat dilihat | Vayola | Riwayat lihat per user | Identity + Katalog | Fadli, Dimas | SCHEMA + DATA | Rendah–Sedang, **requirement tidak jelas** (fitur dihapus dari katalog) | Keputusan produk dulu; lihat doc 12 |
| Profil & rekening penerbit | Dimas | Identitas penerbit + rekening | Identity (Fadli) | Fadli | SCHEMA + IDENTITY | Tinggi (data sensitif) | Schema bank account di B2; masking di B7 |
| Laporan penjualan | Dimas | Transaksi sukses per penerbit | Pembayaran (Ghazy) | Ghazy | DATA + SCHEMA | **Kritis** (tanpa transaksi, angka tetap fixture) | Kontrak order->publisher; seeder transaksi contoh |
| Pengajuan pencairan | Dimas | Saldo pendapatan + rekening | Penjualan (Dimas) + Bank account | Dimas | BUSINESS_LOGIC + SCHEMA | Tinggi (`MIN_WITHDRAWAL = 100000` di `finance.js:14`) | Aturan pencairan diformalkan di B3/B13 |
| Proses pencairan | Lydia | Daftar pengajuan + bukti transfer | Pencairan (Dimas) | Dimas | BUSINESS_LOGIC + DATA | Tinggi | Status machine pencairan disepakati B3 |
| Verifikasi penerbit | Devina | Pengajuan penerbit + status akun | Identity (Fadli) + Profil penerbit (Dimas) | Fadli, Dimas | IDENTITY + BUSINESS_LOGIC | **Kritis** — status demo hanya di localStorage | Model application/review di B2/B5 |
| Status keaktifan pengguna | Devina | User + status | Identity (Fadli) | Fadli | IDENTITY | Tinggi | Kolom status di schema user (B2) |
| Login administrator | Devina | Akun admin + guard | Identity/Auth (Fadli, B6) | Fadli | IDENTITY | Tinggi (semua aksi admin bergantung) | B6 menyediakan guard; admin login dapat dikembangkan dengan akun seeder |
| Agenda & berita | Lydia | Data event/artikel | — | Lydia | SCHEMA + UI | Rendah | Schema sederhana; seeder dari `agenda.json` |
| Agenda & berita (konsumen) | Aprila | Data event/artikel | Agenda (Lydia) | Lydia | DATA | Rendah | Fixture/seeder bersama |
| Komunitas Literasi | **tanpa PIC** | komunitas, membership, topik, balasan, laporan | Identity (Fadli) | Fadli + ? | SCHEMA + IDENTITY + BUSINESS_LOGIC | **Kritis (kepemilikan)** | Harus diputuskan pemilik sebelum B2 menetapkan tabel; lihat doc 12 gap G-01 |
| Moderasi komunitas & diskusi | Lydia | Data komunitas/topik/balasan/laporan | Komunitas (tanpa PIC) | — | DATA + BUSINESS_LOGIC | Tinggi | Sama seperti di atas; Lydia butuh kontrak data dari pemilik domain |
| Monitoring global | Lydia | Statistik transaksi, pengguna, buku | Pembayaran, Identity, Katalog | Ghazy, Fadli, Dimas | DATA | Rendah (read-only) | Agregasi dari seeder dulu |
| Notifikasi/email (reset, approval, status) | **tanpa PIC** | Antrian/queue + template mail | Identity (Fadli) | — | EXTERNAL + BUSINESS_LOGIC | Sedang; `.env.example` masih menyimpan 3 key mailer | Putuskan di B6/B11 |

---

## 3. Urutan pengerjaan yang meminimalkan blocking

1. **Identity + Auth foundation (B6/B7/Fadli)** — membuka semua fitur ber-identitas.
2. **Schema inti: users, publisher, book, category (B2/B4/B5)** — membuka katalog, keranjang, pengelolaan buku.
3. **Order + order item + payment attempt (B2/B5/Ghazy)** — membuka library, invoice, penjualan, riwayat.
4. **Ownership (library) + policy (B7/Devina)** — membuka reader, ulasan, pencarian perpustakaan.
5. **Seeder lintas domain (B8)** — memungkinkan PIC bekerja tanpa menunggu transaksi nyata.
6. **Kontrak B3** — mencegah dua PIC menulis query/status berbeda untuk konsep yang sama.

Tanpa urutan ini, 5 PIC (Ghazy, Devina, Dimas, Aprila, Falih) saling menunggu pada data transaksi yang sama.

---

## 4. Catatan akurasi

- Pemetaan di atas memakai **scope PIC** yang diberikan, bukan definisi UC individual (belum tersedia; lihat `03-use-case-mapping.md`).
- Tidak ada dependency yang diklaim berdasarkan asumsi framework; semua baris punya penanda bukti di kolom “Required capability/data” atau di dokumen domain terkait (`06`, `07`, `08`, `10`).
- Komunitas Literasi dan notifikasi email sengaja ditandai **tanpa PIC** karena pembagian resmi tidak menyebutnya. B1 tidak menetapkan pemilik.