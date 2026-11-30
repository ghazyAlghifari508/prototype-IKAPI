# B7 / 05 — Route Authorization Matrix

Sumber: `php artisan route:list --json` (55 route). Klasifikasi dapat tumpang tindih (satu route memiliki beberapa requirement).

Ringkasan: `auth` 27, `active` 7, `role:admin` 8, `role:publisher` 7, `publisher.approved` 7, `guest` 7, publik/non-guest 21.

---

## 1. Publik (guest & authenticated)

| Method | URI | Name | Middleware | Status |
|---|---|---|---|---|
| GET | `/` | `home` | `web` | PUBLIC |
| GET | `/katalog` | `books.index` | `web` | PUBLIC |
| GET | `/buku/{book:slug}` | `books.show` | `web` | PUBLIC |
| GET | `/buku/{book:slug}/cuplikan` | `books.preview` | `web` | PUBLIC (preview ≠ full read) |
| GET | `/agenda` | `agenda` | `web` | PUBLIC |
| GET | `/agenda/{event}` | `agenda.show` | `web` | PUBLIC |
| GET | `/komunitas` | `community` | `web` | PUBLIC / DEMO |
| GET | `/komunitas/{community}` | `community.show` | `web` | PUBLIC / DEMO |
| GET | `/komunitas/{community}/diskusi` | `community.discussion` | `web` | PUBLIC / DEMO |
| GET | `/komunitas/{community}/diskusi/{topic}` | `community.topic` | `web` | PUBLIC / DEMO |
| GET | `/komunitas/{community}/diskusi/{topic}/balas/{reply?}` | `community.reply` | `web` | PUBLIC / DEMO |
| GET | `/verifikasi-email` | `verification.notice` | `web` | DEMO (requirement final belum ada) |
| GET | `/ui/foundation` | `ui.foundation` | `web` | DEMO/PROOF (non-produk) |
| GET | `/ui/shell/{public,auth,parity,publisher,admin}` | `ui.shell.*` | `web` | DEMO/PROOF (non-produk) |

## 2. Guest-only

| Method | URI | Name | Middleware | Status |
|---|---|---|---|---|
| GET | `/masuk` | `login` | `web, guest` | GUEST_ONLY |
| POST | `/masuk` | `login.store` | `web, guest, throttle:login` | GUEST_ONLY (B6) |
| GET | `/daftar` | `register` | `web, guest` | GUEST_ONLY (form masih demo) |
| GET | `/lupa-kata-sandi` | `password.request` | `web, guest` | GUEST_ONLY (form masih demo) |
| GET | `/admin/masuk` | `admin.login` | `web, guest` | GUEST_ONLY |
| GET | `/penerbit/masuk` | `publisher.login` | `web, guest` | GUEST_ONLY (302 ke login) |
| GET | `/penerbit/daftar` | `publisher.register` | `web, guest` | GUEST_ONLY (302 ke register) |

## 3. Authenticated (+ active)

| Method | URI | Name | Middleware | Status |
|---|---|---|---|---|
| POST | `/keluar` | `logout` | `web, auth` | AUTHENTICATED |
| GET | `/onboarding` | `onboarding` | `web, auth` | AUTHENTICATED (demo content) |
| GET | `/status-pendaftaran-penerbit` | `publisher.status` | `web, auth` | AUTHENTICATED (status page) |
| GET | `/akun/bantuan` | `help` | `web, auth` | AUTHENTICATED |
| GET | `/akun/bantuan/chatbot` | `help.chatbot` | `web, auth` | AUTHENTICATED |
| GET | `/akun/profil` | `profile.show` | `web, auth, active` | AUTHENTICATED + ACTIVE |
| GET | `/akun/pengaturan` | `profile.settings` | `web, auth, active` | AUTHENTICATED + ACTIVE |
| GET | `/keranjang` | `cart` | `web, auth, active` | AUTHENTICATED + ACTIVE |
| GET | `/akun/pesanan` | `orders` | `web, auth, active` | AUTHENTICATED + ACTIVE |
| GET | `/akun/perpustakaan` | `library` | `web, auth, active` | AUTHENTICATED + ACTIVE |
| GET | `/akun/perpustakaan/{book}/baca` | `reader` | `web, auth, active` | AUTHENTICATED + ACTIVE (policy reader belum dipanggil handler) |
| GET | `/akun/ulasan` | `reviews` | `web, auth, active` | AUTHENTICATED + ACTIVE |

## 4. Publisher portal

| Method | URI | Name | Middleware | Status |
|---|---|---|---|---|
| GET | `/penerbit` | `publisher.dashboard` | `web, auth, role:publisher, publisher.approved` | PUBLISHER + APPROVED |
| GET | `/penerbit/buku` | `publisher.books` | idem | PUBLISHER + APPROVED |
| GET | `/penerbit/pesanan` | `publisher.orders` | idem | PUBLISHER + APPROVED |
| GET | `/penerbit/keuangan` | `publisher.payouts` | idem | PUBLISHER + APPROVED |
| GET | `/penerbit/ulasan` | `publisher.reviews` | idem | PUBLISHER + APPROVED |
| GET | `/penerbit/pengaturan` | `publisher.settings` | idem | PUBLISHER + APPROVED |
| GET | `/penerbit/invoice/{order?}` | `publisher.invoice` | idem | PUBLISHER + APPROVED (policy invoice belum dipanggil) |

Catatan: policy `BookPolicy`/`OrderPolicy::viewForPublisher`/`PaymentPolicy::viewForPublisher` tersedia tetapi handler masih fixture; PIC wajib memanggilnya saat data nyata.

## 5. Administrator

| Method | URI | Name | Middleware | Status |
|---|---|---|---|---|
| GET | `/admin` | `admin.dashboard` | `web, auth, role:admin` | ADMIN |
| GET | `/admin/pengguna` | `admin.users` | idem | ADMIN |
| GET | `/admin/katalog` | `admin.catalog` | idem | ADMIN |
| GET | `/admin/moderasi-ulasan` | `admin.review-moderation` | idem | ADMIN |
| GET | `/admin/monitoring` | `admin.monitoring` | idem | ADMIN |
| GET | `/admin/pencairan` | `admin.payouts` | idem | ADMIN |
| GET | `/admin/komunitas` | `admin.communities` | idem | ADMIN |
| GET | `/admin/moderasi-diskusi` | `admin.discussion-moderation` | idem | ADMIN |

## 6. Belum ada route / deferred

| Kebutuhan | Status |
|---|---|
| POST/PUT/DELETE fitur (cart, order, review, buku, withdrawal, dll.) | belum dibuat — PIC; policy tersedia |
| Webhook Midtrans | belum dibuat; trust boundary provider (bukan session) |
| Community write endpoints | blocked (schema belum ada) |
| Reader file streaming | belum ada; lihat 06 §6 |
| Session-aware navigation/logout UI | B9 |