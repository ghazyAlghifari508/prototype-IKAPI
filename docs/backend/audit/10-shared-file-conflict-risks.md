# B1 / 10 — Shared File & Merge Conflict Risks

Fase: **B1 (audit-only)**. Tidak ada refactor dilakukan. Tujuan: memberi B3/B11 daftar file yang dipakai lebih dari satu PIC dan cara memisahkan ownership.

Klasifikasi risiko: **Critical** (hampir pasti konflik + berdampak logika), **High** (konflik sering), **Medium** (konflik sesekali), **Low** (konflik jarang/trivial). Jenis konflik dibedakan: **shared read**, **shared write**, **shared schema**, **shared business logic**, **shared frontend file**.

---

## 1. Matriks file/module

| File/module | Current responsibility | Related PICs | Potential conflict | Risk | Recommended mitigation |
|---|---|---|---|---|---|
| `routes/web.php` (160 baris, 50 route) | Semua route buyer/auth/publisher/admin/UI | **Semua 8 PIC** | Semua PIC menambah/mengubah route di file yang sama; nomor baris bergeser | **Critical** (shared write) | B3 memecah route ke `routes/buyer.php`, `routes/publisher.php`, `routes/admin.php`, `routes/auth.php`; satu PIC satu file |
| `app/Http/Controllers/BuyerPagesController.php` (104) | profile/settings/help/chatbot/cart/orders/library/reader/reviews/agenda | Fadli (profil), Falih (cart/reviews/reader), Ghazy (orders), Aprila (agenda), Devina (library) | 5 PIC mengedit class yang sama | **Critical** (shared business logic) | Pecah per domain di B3 (mis. `CartController`, `OrderController`, `LibraryController`) |
| `resources/views/buyer/checkout/cart.blade.php` (522) | Keranjang **dan** seluruh overlay pembayaran + 4 status | **Falih (cart) + Ghazy (pembayaran)** | Dua PIC menyunting file 522 baris yang sama; markup keranjang dan modal pembayaran bercampur | **Critical** (shared frontend + business logic) | Pisahkan modal pembayaran ke partial (`partials/buyer/checkout/snap.blade.php`) dan handler ke modul JS terpisah; keputusan di B3 |
| `resources/js/ikapi/p6/checkout/cart.js` (256) | Kalkulasi cart + order id + simulasi 7 metode + 4 status | **Falih + Ghazy** | Satu modul dua pemilik; total & status dihitung di file yang sama | **Critical** | B3 memecah menjadi `cart.js` (Falih) dan `payment.js` (Ghazy) dengan kontrak data antar-modul |
| `resources/js/ikapi/demo/state.js` (126) | Registry **21 key** `ikapi_*` + read/write/remove + seed | Semua PIC yang memakai state browser | Satu registry untuk semua domain; perubahan key memengaruhi semua fitur | **Critical** (shared write) | B9 mengganti state layer dengan API/DB; selama transisi, key dipetakan per domain dan perubahan harus lewat satu owner |
| `resources/js/ikapi/demo/session.js` (83) | Role demo, guard portal, `safeNext`, helper ID | Fadli (auth), Devina (admin login), Dimas (portal penerbit) | Guard/identitas dipakai lintas portal | **Critical** (shared business logic) | Ganti dengan middleware/session server (B6/B7); jangan tambah guard baru di sini |
| `resources/js/app.js` (68) | Satu entry Vite; **mengimpor 54 modul** | Semua PIC yang menambah file JS | Dua PIC menambah import di file yang sama; urutan import berpengaruh | **Critical** (shared frontend) | B3 menetapkan modul per halaman (Vite multi-entry atau dynamic import); file ini hanya disentuh foundation |
| `app/Support/Fixtures.php` (169) | Pembacaan semua fixture JSON | Semua PIC | Setiap PIC menambah method fixture | **High** (shared write) | Diganti query Eloquent/DB di B5/B9; jangan menambah method baru tanpa kontrak |
| `app/Models/User.php` (49) | Model user skeleton | Fadli, Devina, Dimas | Semua menambah relasi/fillable/cast | **High** (shared schema + logic) | B5 menetapkan model + relasi inti sebelum PIC menambah |
| `database/migrations/` (3 file) | Schema skeleton | B4 (owner) | PIC menambah migration sendiri-sendiri → bentrok urutan/relasi | **Critical** (shared schema) | Migration **hanya** oleh owner fondasi (B4); PIC tidak membuat migration tanpa persetujuan |
| `database/seeders/` | Seeder kosong | B8 (owner) | Semua PIC menambah seeder data demo | **High** (shared schema/data) | Seeder per domain dengan satu entry `DatabaseSeeder` yang dimiliki B8 |
| `config/` (10 file) | Config Laravel | B2/B4/B6/B7 | Perubahan `auth`, `session`, `database` dari beberapa fase | **Medium** | Hanya foundation yang menyentuh config; didokumentasikan di B3 |
| `composer.json` / `package.json` | Dependency | Foundation | PIC menambah package (mis. Midtrans SDK) | **High** (shared dependency) | Dependency hanya melalui B3/izin; Midtrans ditentukan fase implementasi |
| `resources/js/ikapi/p6/library/index.js` (462) + `views/buyer/library/index.blade.php` (462) | Perpustakaan: tab, favorit, pencarian, status buku | **Devina (library) + Falih (bookmark/reader) + Aprila (pencarian)** | Tiga PIC menyentuh konsep yang sama (status buku, filter) | **High** | B3 menetapkan query scope + komponen list bersama |
| `resources/js/ikapi/p6/orders/index.js` (315) + `views/buyer/orders/index.blade.php` | Riwayat pesanan & status | **Ghazy (status) + Aprila (riwayat)** | Filter status dan label status di file yang sama | **High** | Status enum dari B5; view konsumen tidak menulis status |
| `resources/js/ikapi/p8/finance.js` (500) + `views/publisher/finance.blade.php` | Pendapatan + pengajuan pencairan | **Dimas (ajukan) + Lydia (proses) + Aprila (status)** | Dua PIC menyunting alur pencairan di file yang sama | **High** | Pisahkan pengajuan (penerbit) dan pemrosesan (admin) menjadi halaman/controller berbeda di B3 |
| `resources/js/ikapi/p9/payouts.js` (577) + `views/admin/payouts.blade.php` (297) | Antrean pencairan admin | Lydia + (konsumsi status oleh Aprila) | Aksi admin dan status yang dibaca penerbit | Medium | Status machine pencairan di B3 |
| `resources/js/ikapi/p8/books.js` + `views/publisher/books.blade.php` (424) | Kelola buku penerbit | **Dimas + Lydia (pengawasan katalog)** | Dua halaman mengubah status buku | **High** | Status/flag buku di schema (B2); aksi moderasi terpisah |
| `resources/js/ikapi/p9/users.js` + `views/admin/users.blade.php` | Kelola pengguna & status akun | **Devina (status akun) + Fadli (identitas) + Dimas (penerbit)** | Tiga PIC terkait satu entitas | **High** | Kolom status di B2; aksi hanya lewat controller admin (B7) |
| `resources/js/ikapi/p7/community-core.js` (2489) | Seluruh domain komunitas (5 halaman) | **Tanpa PIC**; Lydia hanya moderasi | Tidak ada owner jelas → semua orang bisa mengubah | **Critical (ownership)** | Putuskan pemilik domain sebelum B3; lihat doc 12 G-01 |
| `views/admin/communities.blade.php`, `views/admin/discussion-moderation.blade.php` | Moderasi komunitas | Lydia + (pemilik komunitas) | Pembacaan/penulisan state komunitas lintas PIC | **High** | Kontrak read-only untuk admin moderasi |
| `resources/views/layouts/*` (6) + `components/ikapi/*` + `partials/*` | Shell & komponen bersama | Semua | Perubahan layout memengaruhi semua halaman | **High** (shared UI) | Hanya B3/B9 yang mengubah; PIC membuat halaman, bukan shell |
| `resources/data/ikapi/*.json` (17) | Sumber data semua halaman | Semua | Perubahan struktur fixture memecah halaman lain | **High** (shared data) | Bekukan struktur setelah B2; pengganti = seeder/model |
| `bootstrap/app.php` | Registrasi middleware | B6/B7 | Dua fase mengubah konfigurasi middleware | Medium | Satu owner (B7) dengan review B6 |
| `resources/views/foundation.blade.php` | Proof-of-pipeline, memanggil guard demo | — | Satu-satunya pemakai `session.js` guard | Low (read-only) | Tidak disentuh PIC |
| `package-lock.json` / `composer.lock` | Lockfile | Semua yang install dependency | Konflik lockfile besar | **High** | Hanya foundation yang mengubah dependency |
| `phpunit.xml`, `tests/` | Testing config | B12 | PIC menambah test dan mengubah config | Medium | B12 menetapkan struktur test |
| `.env.example` | Template env | B10 | Beberapa PIC menambah key | Medium | Hanya B10/B6 yang mengubah |

---

## 2. Skenario tabrakan yang diminta prompt (verifikasi)

| Skenario | Apakah satu file? | Bukti | Kesimpulan |
|---|---|---|---|
| Keranjang (Falih) vs Checkout/Pembayaran (Ghazy) | **Ya** — satu Blade 522 baris + satu modul JS 256 baris | `views/buyer/checkout/cart.blade.php`; `resources/js/ikapi/p6/checkout/cart.js` | **Konflik paling berisiko di proyek ini.** Wajib dipisah di B3 |
| Orders (Ghazy) vs Riwayat/Pesanan masuk (Aprila) | **Ya** untuk halaman riwayat; pesanan masuk penerbit di file terpisah | `buyer/orders/index.js`, `publisher/orders` (`p8/orders.js`) | Status jangan didefinisikan dua kali; gunakan enum B5 |
| Library (Devina) vs Reader (Falih) vs Pencarian perpustakaan (Aprila) | **Ya** untuk halaman perpustakaan; reader terpisah | `p6/library/index.js` + view; `p6/reader/reader.js` | High: konsep “kepemilikan” dipakai tiga PIC, tapi reader file terpisah |
| Publisher books (Dimas) vs Catalog (Vayola) vs Global catalog (Lydia) vs Product list (Aprila) | **Tidak** — halaman berbeda, model yang sama | `p8/books.js`, `buyer/catalog`, `p9/catalog.js` | High di level **schema/model**, bukan file |
| Withdrawals (Dimas ajukan, Lydia proses, Aprila status) | **Tidak** untuk halaman (finance vs payouts vs orders), tapi konsep sama | `p8/finance.js`, `p9/payouts.js`, `buyer/orders` | High di level business logic/status |
| Auth (Fadli) vs Account management (Devina, Dimas) | **Ya** di `User.php` dan `session.js` | `app/Models/User.php`, `demo/session.js` | High: identitas adalah shared schema |
| Komunitas (tanpa PIC) vs Moderasi (Lydia) | **Ya** — state komunitas dibaca admin | `p7/community-core.js`, `p9/discussion-moderation.js`, `p9/communities.js` | Critical karena kepemilikan belum ada |

---

## 3. Rekomendasi pemisahan ownership untuk B3

1. **Route per domain**, bukan satu `web.php`.
2. **Controller per domain**: `CartController`, `CheckoutController`, `OrderController`, `LibraryController`, `ReviewController`, `PublisherBookController`, `PayoutController`, `AdminUserController`, … — menggantikan 5 controller “gemuk” saat ini.
3. **Satu domain = satu folder JS** di bawah `resources/js/ikapi/{domain}/` dengan entry per halaman (bukan satu `app.js` monolit).
4. **Payment overlay dipisah dari cart** (partial Blade + modul JS sendiri).
5. **Status/enum** (order, payment, withdrawal, account, review moderation, book) ditetapkan di B2/B5 dan **hanya dibaca** PIC konsumen.
6. **Migration, seeder, config, dependency** hanya oleh owner fondasi.
7. **Komunitas** harus punya PIC sebelum B3, atau dinyatakan di luar cakupan fase fondasi.
8. Aturan mitigasi ditulis di `docs/backend/architecture/` (B3) dan diulang di panduan PIC (B11).

---

## 4. Batasan analisis

- Risk level ditentukan dari jumlah PIC yang menyentuh **file/konsep yang sama** dan dampak logika — bukan dari frekuensi commit historis (riwayat branch PIC belum ada; semua branch masih commit yang sama).
- Daftar ini bukan daftar final: file baru yang dibuat B4–B8 akan menambah titik sentuh; B3 harus memperbarui matriks.