# B3 / 04 — Routing Architecture

Design-only. **Tidak ada route diubah/ditambah pada B3.** Tabel membedakan `existing` (terdaftar hari ini, terverifikasi `route:list`) dan `proposed` (target fase).

Konvensi: URL & nama route existing **dipertahankan**. Mutasi bisnis tidak boleh lewat `GET`.

---

## 1. Organisasi route target

`routes/web.php` menjadi include entry point:

```php
// iluastrasi, bukan implementasi
require __DIR__.'/web/auth.php';
require __DIR__.'/web/account.php';
require __DIR__.'/web/catalog.php';
require __DIR__.'/web/cart.php';
// ...
```

Alasan: 50 route di satu file = konflik setiap PIC (B1 `10`). Domain route files memisahkan ownership. Nama file final ditetapkan B9.

Middleware target (B7): `web` (default), `auth`, `active` (`EnsureAccountActive`), `role:buyer|publisher|admin`, `publisher.approved`, `can:<policy>`.

---

## 2. Route contract — existing (50)

| Route purpose | Method | URI | Name | Handler (sekarang) | Middleware target | Owner | Consumers |
|---|---|---|---|---|---|---|---|
| Beranda | GET | `/` | `home` | closure | `web` | Vayola | publik |
| Katalog | GET | `/katalog` | `books.index` | closure | `web` | Vayola | publik, cart |
| Detail buku | GET | `/buku/{book:slug}` | `books.show` | closure | `web` | Vayola | publik, cart, ulasan |
| Preview | GET | `/buku/{book:slug}/cuplikan` | `books.preview` | closure | `web` | Vayola | publik |
| Login demo | GET | `/masuk` | `login` | `AuthDemoController@login` | `guest` | Fadli | — |
| Registrasi | GET | `/daftar` | `register` | `AuthDemoController@register` | `guest` | Fadli | — |
| Lupa sandi | GET | `/lupa-kata-sandi` | `password.request` | `AuthDemoController@forgotPassword` | `guest` | Fadli | — |
| Verifikasi email | GET | `/verifikasi-email` | `verification.notice` | `AuthDemoController@verifyEmail` | `guest`/`auth` | Fadli | — |
| Onboarding | GET | `/onboarding` | `onboarding` | `AuthDemoController@onboarding` | `auth` | Fadli | — |
| Status penerbit | GET | `/status-pendaftaran-penerbit` | `publisher.status` | `AuthDemoController@publisherStatus` | `auth` | Fadli | Devina |
| Profil | GET | `/akun/profil` | `profile.show` | `BuyerPagesController@profile` | `auth`,`active` | Fadli | — |
| Pengaturan | GET | `/akun/pengaturan` | `profile.settings` | `BuyerPagesController@settings` | `auth`,`active` | Fadli | — |
| Bantuan | GET | `/akun/bantuan` | `help` | `BuyerPagesController@help` | `auth` | Fadli | — |
| Chatbot | GET | `/akun/bantuan/chatbot` | `help.chatbot` | `BuyerPagesController@chatbot` | `auth` | Fadli | — |
| Keranjang | GET | `/keranjang` | `cart` | `BuyerPagesController@cart` | `auth`,`active` | Falih | Ghazy |
| Pesanan | GET | `/akun/pesanan` | `orders` | `BuyerPagesController@orders` | `auth`,`active` | Aprila | Ghazy |
| Perpustakaan | GET | `/akun/perpustakaan` | `library` | `BuyerPagesController@library` | `auth`,`active` | Devina | Aprila, Falih |
| Reader | GET | `/akun/perpustakaan/{book}/baca` | `reader` | `BuyerPagesController@reader` | `auth`,`active`,`can:read` | Falih | — |
| Ulasan | GET | `/akun/ulasan` | `reviews` | `BuyerPagesController@reviews` | `auth`,`active` | Falih | — |
| Agenda | GET | `/agenda` | `agenda` | `BuyerPagesController@agenda` | `web` | Lydia/Aprila | publik |
| Detail agenda | GET | `/agenda/{event}` | `agenda.show` | `BuyerPagesController@agendaShow` | `web` | Lydia/Aprila | publik |
| Komunitas | GET | `/komunitas` | `community` | `CommunityController@index` | `web` | unassigned | publik |
| Profil komunitas | GET | `/komunitas/{community}` | `community.show` | `CommunityController@show` | `web` | unassigned | publik |
| Ruang diskusi | GET | `/komunitas/{community}/diskusi` | `community.discussion` | `CommunityController@discussion` | `web`/`auth` | unassigned | — |
| Topik | GET | `/komunitas/{community}/diskusi/{topic}` | `community.topic` | `CommunityController@topic` | `web`/`auth` | unassigned | — |
| Balas | GET | `/komunitas/{community}/diskusi/{topic}/balas/{reply?}` | `community.reply` | `CommunityController@reply` | `web`/`auth` | unassigned | — |
| Dashboard penerbit | GET | `/penerbit` | `publisher.dashboard` | `PublisherController@dashboard` | `auth`,`role:publisher`,`publisher.approved` | Dimas | — |
| Kelola buku | GET | `/penerbit/buku` | `publisher.books` | `PublisherController@books` | idem | Dimas | Vayola |
| Pesanan masuk | GET | `/penerbit/pesanan` | `publisher.orders` | `PublisherController@orders` | idem | Dimas | Aprila |
| Keuangan | GET | `/penerbit/keuangan` | `publisher.payouts` | `PublisherController@finance` | idem | Dimas | Lydia |
| Ulasan pembeli | GET | `/penerbit/ulasan` | `publisher.reviews` | `PublisherController@reviews` | idem | Dimas | Falih |
| Pengaturan | GET | `/penerbit/pengaturan` | `publisher.settings` | `PublisherController@settings` | idem | Dimas | — |
| Invoice | GET | `/penerbit/invoice/{order?}` | `publisher.invoice` | `PublisherController@invoice` | idem + `can:view` | Dimas/Devina | — |
| Alias login penerbit | GET | `/penerbit/masuk` | `publisher.login` | `PublisherController@loginAlias` (302) | `guest` | Fadli | — |
| Alias daftar penerbit | GET | `/penerbit/daftar` | `publisher.register` | `PublisherController@registerAlias` (302) | `guest` | Fadli | — |
| Dashboard admin | GET | `/admin` | `admin.dashboard` | `AdminController@dashboard` | `auth`,`role:admin` | Lydia | — |
| Pengguna | GET | `/admin/pengguna` | `admin.users` | `AdminController@users` | idem | Devina | — |
| Katalog global | GET | `/admin/katalog` | `admin.catalog` | `AdminController@catalog` | idem | Lydia | Vayola |
| Moderasi ulasan | GET | `/admin/moderasi-ulasan` | `admin.review-moderation` | `AdminController@reviewModeration` | idem | Lydia | Falih |
| Monitoring | GET | `/admin/monitoring` | `admin.monitoring` | `AdminController@monitoring` | idem | Lydia | — |
| Pencairan | GET | `/admin/pencairan` | `admin.payouts` | `AdminController@payouts` | idem | Lydia | Dimas, Aprila |
| Komunitas admin | GET | `/admin/komunitas` | `admin.communities` | `AdminController@communities` | idem | unassigned | — |
| Moderasi diskusi | GET | `/admin/moderasi-diskusi` | `admin.discussion-moderation` | `AdminController@discussionModeration` | idem | Lydia | — |
| Login admin | GET | `/admin/masuk` | `admin.login` | `AdminController@login` | `guest` | Devina | — |
| Proof foundation | GET | `/ui/foundation` | `ui.foundation` | closure | `web` | — | bukan produk |
| Proof shell ×5 | GET | `/ui/shell/{public,auth,parity,publisher,admin}` | `ui.shell.*` | closure | `web` | — | bukan produk |

---

## 3. Route contract — proposed (target fase)

| Route purpose | Method | Proposed URI | Proposed name | Handler target | Middleware | Owner | Phase |
|---|---|---|---|---|---|---|---|
| Login submit | POST | `/masuk` | `login.store` | `Auth\LoginController@store` | `guest`,`throttle:login` | Fadli | B6/PIC |
| Logout | POST | `/keluar` | `logout` | `Auth\LoginController@destroy` | `auth` | Fadli | B6 |
| Register submit | POST | `/daftar` | `register.store` | `Auth\RegisterController@store` | `guest` | Fadli | PIC |
| Kirim reset | POST | `/lupa-kata-sandi` | `password.email` | `Auth\PasswordResetController@send` | `guest`,`throttle` | Fadli | B6 |
| Reset submit | POST | `/reset-kata-sandi/{token}` | `password.store` | idem | `guest` | Fadli | B6 |
| Kirim ulang verifikasi | POST | `/verifikasi-email/kirim-ulang` | `verification.send` | `Auth\EmailVerificationController@send` | `auth` | Fadli | B6 |
| Verifikasi token | GET | `/verifikasi-email/{id}/{hash}` | `verification.verify` | idem | `auth`,`signed` | Fadli | B6 |
| Simpan onboarding | POST | `/onboarding` | `onboarding.store` | `Auth\OnboardingController@store` | `auth` | Fadli | PIC (provisional) |
| Update profil | PUT | `/akun/profil` | `profile.update` | `Account\ProfileController@update` | `auth`,`active` | Fadli | PIC |
| Upload avatar | POST | `/akun/profil/avatar` | `profile.avatar.store` | idem | `auth`,`active` | Fadli | PIC |
| Update pengaturan | PUT | `/akun/pengaturan` | `profile.settings.update` | `Account\SettingsController@update` | `auth`,`active` | Fadli | PIC |
| Tambah cart item | POST | `/keranjang/item` | `cart.items.store` | `Cart\CartController@store` | `auth`,`active` | Falih | PIC |
| Ubah/hapus cart item | PATCH/DELETE | `/keranjang/item/{book}` | `cart.items.{update,destroy}` | idem | `auth`,`active` | Falih | PIC |
| Checkout | POST | `/keranjang/checkout` | `checkout.store` | `Checkout\CheckoutController@store` | `auth`,`active` | Ghazy | PIC |
| Mulai pembayaran | POST | `/keranjang/pembayaran` | `payment.store` | `Checkout\PaymentController@store` | `auth`,`active` | Ghazy | PIC |
| Status pembayaran (polling) | GET | `/keranjang/pembayaran/{payment}` | `payment.show` | idem | `auth`,`active`,`can:view` | Ghazy | PIC |
| **Webhook gateway** | POST | `/webhooks/midtrans` | `webhooks.midtrans` | `Payment\WebhookController@handle` | **tanpa session auth**, CSRF-excluded endpoint, verifikasi signature | Ghazy | PIC |
| Detail pesanan | GET | `/akun/pesanan/{order}` | `orders.show` | `Orders\OrderController@show` | `auth`,`active`,`can:view` | Aprila/Ghazy | PIC |
| Batalkan pesanan | POST | `/akun/pesanan/{order}/batal` | `orders.cancel` | idem | `auth`,`active`,`can:cancel` | Ghazy | PIC |
| Invoice pembeli | GET | `/akun/pesanan/{order}/invoice` | `orders.invoice` | `Library\InvoiceController@show` | `auth`,`active`,`can:view` | Devina | PIC |
| Simpan progres | POST | `/akun/perpustakaan/{book}/progres` | `reader.progress.store` | `Reader\ProgressController@store` | `auth`,`active`,`can:read` | Falih | PIC |
| Bookmark | POST/DELETE | `/akun/perpustakaan/{book}/bookmark` | `reader.bookmarks.{store,destroy}` | `Reader\BookmarkController` | idem | Falih | PIC |
| Berkas buku terlindungi | GET | `/akun/perpustakaan/{book}/berkas` | `reader.asset` | `Reader\AssetController@show` | `auth`,`active`,`can:read` | Falih/Devina | PIC |
| Tulis ulasan | POST | `/buku/{book}/ulasan` | `reviews.store` | `Reviews\ReviewController@store` | `auth`,`active` | Falih | PIC |
| Ubah/hapus ulasan | PUT/DELETE | `/akun/ulasan/{review}` | `reviews.{update,destroy}` | idem | `auth`,`active`,`can:update` | Falih | PIC |
| Lapor konten | POST | `/lapor` | `reports.store` | `Reviews\ReportController@store` | `auth` | Lydia | PIC |
| Balas ulasan | POST | `/penerbit/ulasan/{review}/balas` | `publisher.reviews.reply` | `Publisher\ReviewController@reply` | `auth`,`role:publisher`,`publisher.approved`,`can:reply` | Dimas | PIC |
| Kelola buku (create) | POST | `/penerbit/buku` | `publisher.books.store` | `Publisher\BookController@store` | publisher group | Dimas | PIC |
| Kelola buku (update/hapus) | PUT/DELETE | `/penerbit/buku/{book}` | `publisher.books.{update,destroy}` | idem | + `can:update` | Dimas | PIC |
| Simpan profil penerbit | PUT | `/penerbit/pengaturan` | `publisher.settings.update` | `Publisher\ProfileController@update` | publisher group | Dimas | PIC |
| Simpan rekening | PUT | `/penerbit/pengaturan/rekening` | `publisher.bank.update` | idem | + `can:update` | Dimas | PIC |
| Ajukan pencairan | POST | `/penerbit/keuangan` | `publisher.withdrawals.store` | `Publisher\FinanceController@store` | publisher group | Dimas | PIC |
| Approval/reject penerbit | POST | `/admin/penerbit/{publisher}/{decision}` | `admin.publishers.decide` | `Admin\PublisherController@decide` | `auth`,`role:admin` | Devina | PIC |
| Status akun | PUT | `/admin/pengguna/{user}/status` | `admin.users.status` | `Admin\UserController@status` | admin | Devina | PIC |
| Take down/restore buku | PUT | `/admin/katalog/{book}/status` | `admin.catalog.status` | `Admin\CatalogController@status` | admin | Lydia | PIC |
| Moderasi ulasan | PUT | `/admin/moderasi-ulasan/{review}` | `admin.reviews.moderate` | `Admin\ReviewModerationController@update` | admin | Lydia | PIC |
| Proses pencairan | PUT | `/admin/pencairan/{withdrawal}` | `admin.withdrawals.update` | `Admin\PayoutController@update` | admin | Lydia | PIC |
| CRUD agenda/berita | POST/PUT/DELETE | `/admin/agenda`, `/admin/berita` | `admin.events.*`, `admin.news.*` | `Admin\ContentController` | admin | Lydia | PIC |
| Komunitas (bila disetujui) | POST/DELETE | `/komunitas/{community}/anggota`, `/topik`, `/balasan` | `community.*` | `Community\*` | `auth`,`can` | **unassigned** | Provisional |

**Catatan penamaan:** nama baru tidak menimpa nama existing (`login` tetap GET; submit memakai `login.store`). Tidak ada route ganda.

---

## 5. Webhook boundary

- Hanya satu endpoint: `POST /webhooks/midtrans` (name `webhooks.midtrans`).
- Pengecualian CSRF **hanya** path ini (Laravel `validateCsrfTokens(except: ['webhooks/midtrans'])`), bukan global.
- Tidak memakai session buyer sebagai autentikasi; verifikasi dilakukan dari signature + rekonsiliasi status ke gateway (C-11).
- Idempotent via `payment_notifications.payload_hash` (B2 `04`).
- HTTPS wajib saat eksternal (B10/production).
- Frontend callback (`?status=success` dari Snap) **bukan** bukti pembayaran (C-10/C-12).

---

## 6. Blade vs JSON

| Kebutuhan | Bentuk |
|---|---|
| Semua halaman produk | Blade server-rendered |
| Cart add/remove/count | JSON (`cart.items.*`) + update UI |
| Checkout & payment initiation | POST JSON/redirect, respons terstruktur |
| Status pembayaran | JSON polling `payment.show` |
| Filter katalog | Blade dengan query string (boleh client-side seperti existing, read-only) |
| Reader progress/bookmark | JSON kecil |
| Admin/publisher forms | Blade + POST/PUT + redirect/flash |

Tidak ada REST API penuh untuk halaman Blade (B3 §9.4).