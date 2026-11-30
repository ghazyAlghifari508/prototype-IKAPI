# B1 / 04 — Frontend & Route Inventory

Fase: **B1 (audit-only)**. Sumber: `php artisan route:list --except-vendor` (50 route), `routes/web.php`, 5 controller, 78 Blade view, 54 modul JS.

Klasifikasi kesiapan backend: `STATIC_UI`, `FIXTURE_BASED`, `BROWSER_SIMULATION`, `PARTIAL_BACKEND`, `DATABASE_BACKED`, `EXTERNAL_INTEGRATION`, `UNVERIFIED`.

Hasil klasifikasi menyeluruh: **tidak ada satu pun halaman `DATABASE_BACKED` atau `EXTERNAL_INTEGRATION`**; semua halaman produk adalah `STATIC_UI`/`FIXTURE_BASED` + `BROWSER_SIMULATION`.

---

## 1. Ringkasan route

| Kelompok | Jumlah route | Controller / closure | Catatan |
|---|---|---|---|
| Publik & katalog | 4 | closure (`routes/web.php:13-40`) | `/`, `/katalog`, `/buku/{book:slug}`, `/buku/{book:slug}/cuplikan` |
| Auth demo | 6 | `AuthDemoController` | `/masuk`, `/daftar`, `/lupa-kata-sandi`, `/verifikasi-email`, `/onboarding`, `/status-pendaftaran-penerbit` |
| Akun & alur pembeli | 11 | `BuyerPagesController` | profil, pengaturan, bantuan, chatbot, keranjang, pesanan, perpustakaan, reader, ulasan, agenda, agenda detail |
| Komunitas | 5 | `CommunityController` | direktori, profil, ruang diskusi, topik, balas |
| Portal penerbit | 9 | `PublisherController` | dashboard, buku, pesanan, keuangan, ulasan, pengaturan, invoice, 2 alias redirect |
| Portal admin | 9 | `AdminController` | dashboard, pengguna, katalog, moderasi ulasan, monitoring, pencairan, komunitas, moderasi diskusi, login |
| **Produk total** | **44** | — | Semua `GET` |
| Proof-of-pipeline | 6 | closure | `ui/foundation`, 5 `ui/shell/*` — bukan halaman produk (`routes/web.php:124-160`) |

Tidak ada route `POST/PUT/PATCH/DELETE`, tidak ada route parameter selain `{book}`, `{event}`, `{community}`, `{topic}`, `{reply?}`, `{order?}`.

---

## 2. Page inventory (format wajib)

Kolom “Current data source” = sumber data yang benar-benar dibaca hari ini. Kolom “Required backend operation” = operasi yang dibutuhkan saat backend aktif (bukan implementasi B1).

| Page | Actor | Route (name) | Controller | Blade view | JS module | Current data source | Required backend operation | PIC |
|---|---|---|---|---|---|---|---|---|
| Beranda | Guest/buyer | `/` (`home`) | closure `routes/web.php:13` | `buyer/home.blade.php` + partials hero/categories/shelf/agenda | `buyer/home.js`, `buyer/shared.js`, `shell.js` | `Fixtures::home()` → `home.json` + `books.json` | Query buku terbaru/terlaris, kategori, agenda | Vayola (UC-04/06) |
| Katalog | Guest/buyer | `/katalog` (`books.index`) | closure `:20` | `buyer/catalog/index.blade.php` + `partials/buyer/catalog/filters` | `buyer/catalog.js` | `Fixtures::catalog()` → `catalog.json` + filter client-side | Query katalog + filter/pencarian server (atau query scoped) | Vayola (UC-04/05/21) |
| Detail buku | Guest/buyer | `/buku/{book:slug}` (`books.show`) | closure `:26` | `buyer/books/show.blade.php` + 5 partial | `buyer/detail.js` | `Fixtures::book($slug)` → `books.json`; 404 jika slug tak dikenal | Query buku by slug, ulasan, rating | Vayola (UC-06) |
| Preview buku | Guest/buyer | `/buku/{book:slug}/cuplikan` (`books.preview`) | closure `:36` | `buyer/books/preview.blade.php` | `buyer/preview.js` | `Fixtures::preview()` → `preview.json` (halaman contoh) | Ambil sampel halaman buku (akses publik terbatas) | Vayola (UC-08) |
| Login demo | Guest | `/masuk` (`login`) | `AuthDemoController@login` | `auth-demo/login.blade.php` | `p6/auth/login.js` | Role + kredensial diproses browser; tulis `ikapi_buyer_session_demo` / `ikapi_publisher_session_demo` | POST login, verifikasi kredensial, session server | Fadli (UC-02/29) |
| Registrasi demo | Guest | `/daftar` (`register`) | `AuthDemoController@register` | `auth-demo/register.blade.php` | `p6/auth/register.js` | Validasi browser; penerbit menulis `ikapi_publisher_application_demo` | POST register buyer/publisher, simpan user + pengajuan | Fadli (UC-01/28) |
| Lupa kata sandi | Guest | `/lupa-kata-sandi` (`password.request`) | `AuthDemoController@forgotPassword` | `auth-demo/forgot-password.blade.php` | `p6/auth/forgot-password.js` | Toast + timer saja | Kirim email reset (broker Laravel) | Fadli (UC-03/26 scope auth) |
| Verifikasi email | Guest | `/verifikasi-email` (`verification.notice`) | `AuthDemoController@verifyEmail` | `auth-demo/verify-email.blade.php` | `p6/auth/verify-email.js` | Toast/resend simulasi | Kirim ulang verifikasi, verifikasi token | Fadli (UC-01) |
| Onboarding preferensi | Guest/buyer | `/onboarding` (`onboarding`) | `AuthDemoController@onboarding` | `auth-demo/onboarding.blade.php` | `p6/auth/onboarding.js` | Tulis `ikapi_reading_prefs_demo` | Simpan preferensi per user | **Tanpa PIC** (lihat doc 12) |
| Status pendaftaran penerbit | Guest/publisher | `/status-pendaftaran-penerbit` (`publisher.status`) | `AuthDemoController@publisherStatus` | `auth-demo/publisher-status.blade.php` | `p6/auth/publisher-status.js` | `ikapi_publisher_application_demo` + `ikapi_publisher_status_preview` | Query status pengajuan milik user | Fadli (UC-28)/Devina (UC-40) |
| Profil saya | Buyer | `/akun/profil` (`profile.show`) | `BuyerPagesController@profile` | `buyer/account/profile.blade.php` | `p6/account/profile.js` | `ikapi_user_profile` (baca/tulis) | GET/PUT profil user | Fadli (UC-03) |
| Pengaturan akun | Buyer | `/akun/pengaturan` (`profile.settings`) | `BuyerPagesController@settings` | `buyer/account/settings.blade.php` | `p6/account/settings.js` | `ikapi_user_profile`, `ikapi_user_preferences` | Ubah password, preferensi notifikasi | Fadli (UC-03) |
| Bantuan akun | Buyer | `/akun/bantuan` (`help`) | `BuyerPagesController@help` | `buyer/account/help.blade.php` | `p6/account/help.js` | `Fixtures::get('faq')` → `faq.json` | Query FAQ (CMS) atau tetap static | Fadli (UC-26) |
| Chatbot bantuan | Buyer | `/akun/bantuan/chatbot` (`help.chatbot`) | `BuyerPagesController@chatbot` | `buyer/help/chatbot.blade.php` | `p6/help/chatbot.js` + `buyer/chatbot-widget.js` | Rekomendasi buku hardcode di view; pesan demo | Endpoint chatbot/rekomendasi (keputusan produk) | Fadli (UC-26) |
| Keranjang & pembayaran | Buyer | `/keranjang` (`cart`) | `BuyerPagesController@cart` | `buyer/checkout/cart.blade.php` (522) | `p6/checkout/cart.js` | **2 item hardcode** di Blade; total dari `data-price`; **tanpa localStorage** | CRUD cart di DB + pembuatan order + pembayaran | Falih (UC-09/10) + Ghazy (UC-11–16) |
| Riwayat pesanan | Buyer | `/akun/pesanan` (`orders`) | `BuyerPagesController@orders` | `buyer/orders/index.blade.php` | `p6/orders/index.js` | `Fixtures::get('orders-p6')` → 5 order fixture; filter status di browser | Query order milik user + status | Aprila (UC-17) + Ghazy (status) |
| Perpustakaan saya | Buyer | `/akun/perpustakaan` (`library`) | `BuyerPagesController@library` | `buyer/library/index.blade.php` | `p6/library/index.js` | Atribut statis `data-purchased`/`data-status`; `ikapi_user_profile` | Query kepemilikan buku + status baca | Devina (UC-23) |
| Web reader | Buyer | `/akun/perpustakaan/{book}/baca` (`reader`) | `BuyerPagesController@reader` | `buyer/reader/show.blade.php` | `p6/reader/reader.js` | `reader.json` (`pages`, `bookmarks`) + 3 key reader | Verifikasi lisensi, muat halaman, simpan posisi | Falih (UC-18/19) |
| Riwayat ulasan | Buyer | `/akun/ulasan` (`reviews`) | `BuyerPagesController@reviews` | `buyer/reviews/index.blade.php` | `p6/reviews/index.js` | `reviews.json` + `ikapi_user_review_history`, `ikapi_rating_*` | Query ulasan milik user, ubah/hapus | Falih (UC-07/20) |
| Agenda literasi | Guest/buyer | `/agenda` (`agenda`) | `BuyerPagesController@agenda` | `buyer/agenda/index.blade.php` | `p6/agenda/index.js` | `agenda.json` (3 event, 3 artikel) via `window.IKAPI_P6_DATA` | Query event/berita | Lydia (UC-25/43) + Aprila (UC-25) |
| Detail agenda | Guest/buyer | `/agenda/{event}` (`agenda.show`) | `BuyerPagesController@agendaShow` | `buyer/agenda/show.blade.php` | `p6/agenda/show.js` | `agenda-detail.json` (`ev-1..3`); 404 untuk id lain | Query event by id + pendaftaran | Lydia (UC-25/46) |
| Komunitas (direktori) | Guest/buyer | `/komunitas` (`community`) | `CommunityController@index` | `buyer/community/index.blade.php` | `p7/directory.js` + `p7/community-core.js` | `community-seed.json` + `window.IKAPI_P7`; state di localStorage | Query komunitas | **Tanpa PIC** |
| Profil komunitas | Guest/buyer | `/komunitas/{community}` (`community.show`) | `CommunityController@show` | `buyer/community/show.blade.php` | `p7/profile.js` + core | `community-seed.json` + `ikapi_community_memberships_demo` | Query komunitas + membership | **Tanpa PIC** |
| Ruang diskusi | Guest/buyer | `/komunitas/{community}/diskusi` (`community.discussion`) | `CommunityController@discussion` | `buyer/community/discussion.blade.php` | `p7/discussion.js` + core | `community-seed.json`; topik baru di `ikapi_community_topics_demo` | Query topik + create topic | **Tanpa PIC** |
| Detail topik | Guest/buyer | `/komunitas/{community}/diskusi/{topic}` (`community.topic`) | `CommunityController@topic` | `buyer/community/topic.blade.php` | `p7/topic.js` + core | seed + `ikapi_community_replies_demo` | Query topik + balasan | **Tanpa PIC** |
| Balas komentar | Guest/buyer | `/komunitas/{community}/diskusi/{topic}/balas/{reply?}` (`community.reply`) | `CommunityController@reply` | `buyer/community/reply.blade.php` | `p7/reply.js` + core | seed + replies/reports localStorage | Simpan balasan + laporan | **Tanpa PIC** |
| Dashboard penerbit | Publisher | `/penerbit` (`publisher.dashboard`) | `PublisherController@dashboard` | `publisher/dashboard.blade.php` | `p8/dashboard.js` | `publisher.json` `DEMO/FILLED`; KPI hardcode di view | Agregasi penjualan/pendapatan penerbit | Dimas (UC-31) |
| Kelola buku | Publisher | `/penerbit/buku` (`publisher.books`) | `PublisherController@books` | `publisher/books.blade.php` | `p8/books.js` | `publisher.json`; tabel DOM-only | CRUD buku + upload file + publish/unpublish | Dimas (UC-32/33) |
| Pesanan masuk | Publisher | `/penerbit/pesanan` (`publisher.orders`) | `PublisherController@orders` | `publisher/orders.blade.php` | `p8/orders.js` | `publisher.json` `BASE_ORDERS` | Query order item milik penerbit | Dimas (UC-34) |
| Pendapatan & pencairan | Publisher | `/penerbit/keuangan` (`publisher.payouts`) | `PublisherController@finance` | `publisher/finance.blade.php` | `p8/finance.js` | `publisher.json` `BASE`; state memori; `MIN_WITHDRAWAL=100000` | Saldo dari transaksi + pengajuan pencairan | Dimas (UC-36), Lydia (UC-44), Aprila (UC-37) |
| Ulasan pembeli | Publisher | `/penerbit/ulasan` (`publisher.reviews`) | `PublisherController@reviews` | `publisher/reviews.blade.php` | `p8/reviews.js` | `publisher.json` `BASE_REVIEWS` | Query ulasan buku + balas | Dimas (UC-38) |
| Pengaturan profil | Publisher | `/penerbit/pengaturan` (`publisher.settings`) | `PublisherController@settings` | `publisher/settings.blade.php` | `p8/settings.js` | `publisher.json` `SAVED_PROFILE`, `SAVED_BANK` | Update profil + rekening (sensitif) | Dimas (UC-30) |
| Invoice penjualan | Publisher | `/penerbit/invoice/{order?}` (`publisher.invoice`) | `PublisherController@invoice` | `publisher/invoice.blade.php` | `p8/invoice.js` | `publisher.json` + `{order}` hanya untuk link | Render invoice dari order nyata / PDF | Dimas (UC-35) |
| Alias login penerbit | Publisher | `/penerbit/masuk` (`publisher.login`) | `PublisherController@loginAlias` | — (302) | — | Redirect ke `login?role=publisher` | Login publisher (server) | Fadli (UC-29) |
| Alias daftar penerbit | Publisher | `/penerbit/daftar` (`publisher.register`) | `PublisherController@registerAlias` | — (302) | — | Redirect ke `register?role=publisher` | Registrasi publisher (server) | Fadli (UC-28) |
| Dashboard admin | Admin | `/admin` (`admin.dashboard`) | `AdminController@dashboard` | `admin/dashboard.blade.php` | `p9/dashboard.js` | `admin.json`; KPI hardcode | Agregasi global | Lydia (UC-43) |
| Kelola pengguna | Admin | `/admin/pengguna` (`admin.users`) | `AdminController@users` | `admin/users.blade.php` | `p9/users.js` | `admin.json` `BASE_USERS`; aksi DOM-only | Query user, approve/reject penerbit, aktif/nonaktif | Devina (UC-40) |
| Pengawasan katalog | Admin | `/admin/katalog` (`admin.catalog`) | `AdminController@catalog` | `admin/catalog.blade.php` | `p9/catalog.js` | `admin.json` `BASE_CATALOG` | Query katalog global + take down | Lydia (UC-41) |
| Moderasi ulasan | Admin | `/admin/moderasi-ulasan` (`admin.review-moderation`) | `AdminController@reviewModeration` | `admin/review-moderation.blade.php` | `p9/review-moderation.js` | `admin.json` `BASE_REPORTS`/`BASE_RECORDS` | Query laporan + aksi hapus/pertahankan | Lydia (UC-42) |
| Monitoring global | Admin | `/admin/monitoring` (`admin.monitoring`) | `AdminController@monitoring` | `admin/monitoring.blade.php` | `p9/monitoring.js` | `admin.json` `BASE_TX` | Agregasi transaksi + filter | Lydia (UC-43) |
| Kelola pencairan | Admin | `/admin/pencairan` (`admin.payouts`) | `AdminController@payouts` | `admin/payouts.blade.php` | `p9/payouts.js` | `admin.json` `BASE_PAYOUTS` (status proses/selesai/ditolak) | Proses pencairan + upload bukti | Lydia (UC-44/45) |
| Kelola komunitas | Admin | `/admin/komunitas` (`admin.communities`) | `AdminController@communities` | `admin/communities.blade.php` | `p9/communities.js` | `admin.json` + state komunitas demo | CRUD komunitas | **Tanpa PIC** (Lydia hanya moderasi) |
| Moderasi diskusi | Admin | `/admin/moderasi-diskusi` (`admin.discussion-moderation`) | `AdminController@discussionModeration` | `admin/discussion-moderation.blade.php` | `p9/discussion-moderation.js` | `admin.json` + `ikapi_discussion_reports_demo` | Query laporan diskusi + tindakan | Lydia (moderasi) |
| Login administrator | Admin | `/admin/masuk` (`admin.login`) | `AdminController@login` | `admin/login.blade.php` | `p9/login.js` | Menerima kredensial apa pun; tulis `ikapi_admin_session_demo` | POST login admin + guard role | Devina (UC-39) |
| 404 | — | — | exception handler | `errors/404.blade.php` | — | — | — | — |
| 6 halaman `ui/*` | — | `ui.*` | closure | `foundation` + 5 `ui/shell-*` | `app.js` | fixture | Bukan produk; jangan dijadikan target integrasi | — |

---

## 3. Rincian per halaman: form, aksi, mutasi state, otorisasi

| Page | `<form>` | Tombol/aksi utama | Mutasi state (klien) | Otorisasi saat ini | Otorisasi yang dibutuhkan |
|---|---|---|---|---|---|
| Login | 1 (`#auth-form`, tanpa action/method/CSRF) | Masuk, toggle role, lupa sandi, daftar | tulis session demo | Tidak ada | Guest only |
| Registrasi | 2 (`buyer-form`, `publisher-form`) | Daftar (buyer/publisher), ganti role, step wizard | tulis aplikasi penerbit | Tidak ada | Guest only |
| Lupa sandi / verifikasi | 1 / 0 | Kirim tautan, kirim ulang OTP | Toast saja | Tidak ada | Guest only |
| Onboarding | 0 | 4 langkah wizard | tulis `ikapi_reading_prefs_demo` | Tidak ada | Buyer login |
| Profil / pengaturan | 1 / 1 | Simpan profil, ubah sandi, toggle notifikasi | tulis `ikapi_user_profile`, `ikapi_user_preferences` | Tidak ada | Buyer login + milik sendiri |
| Keranjang | 0 | Hapus item, favorit, lanjut bayar, 7 metode, 4 status | **tidak ada persistence**; hanya DOM | Tidak ada | Buyer login + order milik sendiri |
| Pesanan | 0 | Filter status, lihat detail | filter di memori | Tidak ada | Buyer login + milik sendiri |
| Perpustakaan | 0 | Tab, cari, sort, favorit, tandai selesai | `dataset` DOM + profil | Tidak ada | Buyer login + ownership |
| Reader | 0 | Navigasi halaman, TOC, bookmark, font/tema, fullscreen | `ikapi_reader_settings/bookmarks/pos_*` | Tidak ada | Buyer login + lisensi |
| Ulasan | 1 (modal edit) | Edit, hapus, kirim | `ikapi_user_review_history`, `ikapi_rating_*` | Tidak ada | Buyer login + syarat pembelian |
| Agenda | 0 | Tab agenda/berita, simpan kalender (.ics) | tidak ada | Tidak ada | Publik |
| Agenda detail | 0 | Daftar event (modal) | tidak ada | Tidak ada | Publik (+ login untuk daftar?) |
| Komunitas (5 halaman) | 1–2 (topik/reply) | Join/leave, buat topik, balas, lapor, reaksi | 6 key komunitas + laporan | Tidak ada | Login + membership (keputusan produk) |
| Portal penerbit (7 halaman) | 1–2 (buku, keuangan, pengaturan) | CRUD buku, ajukan pencairan, balas ulasan, simpan rekening, cetak invoice | state memori saja (0 localStorage) | Tidak ada | Publisher approved + data sendiri |
| Portal admin (9 halaman) | 1 (`drawer-form` komunitas) | Approve/tolak, take down, hapus ulasan, proses pencairan, upload bukti | state memori saja | Tidak ada | Admin |

---

## 4. Shared components dan layout (dari inventaris 78 view)

| Layout | Dipakai oleh | Catatan |
|---|---|---|
| `layouts/public` | 20 view buyer + `errors/404` + `ui/shell-public` + `ui/shell-home-parity` | 112px header, footer varian, slot chatbot |
| `layouts/auth` | 4 auth-demo + `ui/shell-auth` | split card 5/7 kolom |
| `layouts/plain` | onboarding, publisher-status, reader, invoice, admin/login | tanpa header/footer global |
| `layouts/portal` | di-extend `layouts/publisher` & `layouts/admin` | sidebar + topbar + banner |
| `layouts/publisher` | 6 halaman penerbit + `ui/shell-publisher` | — |
| `layouts/admin` | 8 halaman admin + `ui/shell-admin` | — |

Komponen: `x-ikapi.book-card` (4 pemakai), `x-ikapi.head` (4 layout), `x-ikapi.form-field` (1), `x-ikapi.modal` (2 ui), `x-ikapi.toast` (1) — sedangkan 11 halaman portal menduplikasi markup toast mentah (lihat doc 10).

---

## 5. Temuan struktural halaman

| Temuan | Bukti | Dampak |
|---|---|---|
| 18 `<form>` di 14 view, **0 `@csrf`**, 0 `action`/`method` | inventaris 78 view; `grep @csrf` kosong | Semua submit adalah simulasi; B6 harus menambahkan CSRF |
| 4 halaman hanya bisa dibuka dengan data contoh 1 buku | reader (`TOTAL_BOOK_PAGES = 268` hardcode), preview (`bookSlug` fix), ulasan (`ikapi_rating_laskar_aksara`) | Integrasi backend perlu generalisasi per buku |
| Cart tidak punya persistence sama sekali | `grep -c localStorage cart.js` = 0 | “Tambah ke keranjang” dari katalog/detail hanya menampilkan toast |
| Sidebar akun diduplikasi di 6 view | `buyer/account/*`, `orders`, `library`, `reviews` | Kandidat partial (B9) |
| `admin/login.blade.php` masih memuat link mentah | `:80` `../user/lupa_kata_sandi_desktop.html`, `:100` `{{ '/admin' }}` | Link mati/keras; perbaikan UI kecil (bukan B1) |
| Halaman proof `ui/*` bukan produk | komentar `routes/web.php:124-126,151` | Jangan dimasukkan ke cakupan integrasi |
| 3 view memakai `@json` global (`window.IKAPI_P6_DATA`, `IKAPI_P7`, `IKAPI_P9`) | `buyer/orders`, `reader`, `reviews`, `agenda*`, `admin/*` | Kontrak data sementara; B9 memutuskan apakah tetap inline JSON atau API |