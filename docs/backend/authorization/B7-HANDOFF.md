# B7 HANDOFF — Authorization & Access Control → B8

Branch: `feature/backend-foundation`. Starting commit: `13c579a` (B6). Perubahan B7 belum di-commit.
Runtime: MySQL 8.4.3; DB test `ikapi_marketplace_test`.

---

## A. Phase summary

Fondasi otorisasi bersama selesai: 3 middleware (`active`, `role`, `publisher.approved`), 21 policy, 1 gate entitlement (`readBook`), proteksi route portal/buyer, dan 111 test otorisasi. Full suite **219 test / 1045 assertion** lulus; PHPStan level 7 scope authz **0 error**.

---

## B. Repository state

| Item | Kondisi |
|---|---|
| Branch | `feature/backend-foundation` |
| Starting commit | `13c579a feat(auth): implement B6 shared session authentication` |
| Middleware baru | `app/Http/Middleware/EnsureAccountIsActive.php`, `EnsureUserHasRole.php`, `EnsurePublisherIsApproved.php` |
| Policy baru | 21 file di `app/Policies/` |
| Gate | `readBook` di `AppServiceProvider` |
| Route | `routes/web.php` (grup buyer/publisher/admin) |
| Bootstrap | `bootstrap/app.php` (alias middleware) |
| Model | anotasi PHPDoc `@property` enum status (tanpa perubahan perilaku) |
| Tests | `tests/Feature/Authorization/` (8 file + trait fixture) |
| Migrations/seeders/factories | **tidak berubah** |
| Frontend | **tidak ada perubahan** (tanpa redesign) |
| Commit | belum dilakukan |

---

## C. Canonical authorization inventory

| Komponen | Nilai |
|---|---|
| Role | `UserRole`: buyer, publisher, admin (satu kolom) |
| Account status | `AccountStatus`: active, inactive, suspended |
| Publisher approval | `PublisherStatus`: pending, approved, rejected |
| Alias middleware | `active`, `role`, `publisher.approved` |
| Gate | `readBook` |
| Policy | User, Book, Cart, Order, OrderItem, Payment, BookEntitlement, ReadingProgress, Bookmark, Review, ReviewReply, ContentReport, PublisherProfile, PublisherVerification, PublisherBankAccount, PublisherEarning, Withdrawal, Event, NewsArticle, Category, AdminAuditLog |

---

## D. Resource ownership inventory

| Resource | Ownership | Query |
|---|---|---|
| User/BuyerProfile | self | `users.id` / `buyerProfile` |
| Cart | `carts.user_id` | `user->cart` |
| Order | `orders.buyer_user_id` | `Order::forBuyer()` |
| OrderItem | order buyer / item publisher | policy `view` |
| Payment | via order buyer | policy `view`/`initiate` |
| Invoice | derived order | policy order |
| Entitlement | `book_entitlements.user_id` | Gate `readBook` |
| ReadingProgress/Bookmark | `user_id` | policy |
| Review | `user_id` (author), admin moderasi | policy |
| PublisherProfile | `publisher_profiles.user_id` | policy |
| Book | `books.publisher_profile_id` | `Book::ownedBy()` |
| BankAccount | `publisher_profile_id` | policy |
| Earning | `publisher_profile_id` | `forPublisher()` |
| Withdrawal | `publisher_profile_id` | `forPublisher()` |
| Event/News/Category | admin | policy |
| Community | **blocked** (tanpa model) | — |

---

## E. Instructions for B8

Buat akun development persisted (hash password; tanpa bypass login) yang kompatibel policy:

**Identitas minimum**
- Buyer A aktif (cart, order pending, order paid, entitlement, review/bookmark).
- Buyer B aktif (resource berbeda untuk uji cross-owner).
- Buyer C aktif tanpa entitlement.
- Publisher A approved (buku, rekening, earning, withdrawal).
- Publisher B approved (buku/keuangan berbeda).
- Publisher pending (profile pending, akun active).
- User inactive dan suspended.
- Administrator aktif.

**Skenario commerce**
- Order pending (`awaiting_payment`) dan paid; payment pending/paid.
- Entitlement hanya dari order paid.
- Order multi-penerbit (item A + B) untuk uji projection.
- Earning per item; withdrawal status requested/approved/completed/rejected.
- Bank account terenkripsi (cast B5).

**Nilai enum** harus persis: role buyer/publisher/admin; status active/inactive/suspended; publisher pending/approved/rejected; order/payment/earning/withdrawal sesuai B5 `03`.

Password development hanya local/testing; jangan hardcode kredensial di source production.

---

## F. Instructions for B9

- Route demo yang masih publik: `/komunitas/*`, `/verifikasi-email`, `/ui/*`; form registrasi/lupa sandi/verifikasi/onboarding/status penerbit masih demo.
- Navigasi/header belum session-aware; tombol "Keluar Akun" masih anchor GET ke `login`.
- Halaman `/penerbit/*` dan `/admin/*` kini wajib login role sesuai; data yang dirender masih fixture, bukan data server.
- Mixed-mode: demo identity tidak memberi akses nyata; jangan menaruh data sensitif di halaman demo.
- Demo state (`demo/state.js`, `demo/session.js`, `community-core.js`, `buyer/detail.js`) baru boleh dihapus setelah semua consumer pindah ke `$request->user()` dan logout POST.

---

## G. Instructions for feature development

| PIC | Middleware | Policy/Gate | Ownership | Wajib dipanggil saat handler dibuat |
|---|---|---|---|---|
| Fadli | `auth,active`; guest auth pages | UserPolicy view/update | self | update profil |
| Ghazy | `auth,active` | CartPolicy checkout, OrderPolicy view, PaymentPolicy view/initiate | cart/order/payment | checkout, payment, webhook terpisah |
| Falih | `auth,active` | BookPolicy bookmark/review, BookmarkPolicy, ReadingProgressPolicy, Gate readBook | user_id/entitlement | reader, review, bookmark, progress |
| Dimas | `auth,role:publisher,publisher.approved` | BookPolicy, BankAccount/Earning/Withdrawal/ReviewReply | publisher_profile_id | CRUD buku, keuangan, balasan |
| Devina | `auth,role:admin`; `auth` status | UserPolicy manageStatus, PublisherVerificationPolicy, OrderPolicy view | admin | approval/status/invoice |
| Lydia | `auth,role:admin` | Review/Report/Withdrawal process/Event/News/Category | admin | moderasi, konten, pencairan |
| Vayola | publik | BookPolicy view, CategoryPolicy | published | katalog |
| Aprila | `auth,active` | OrderPolicy viewAny, EntitlementPolicy viewAny, WithdrawalPolicy viewAny | buyer/publisher | listing ter-scope |

Larangan: role dari browser, ownership dari ID request, admin blanket, policy sebagai mutasi bisnis, query global lalu filter di JS.

---

## H. Deferred enforcement

| Item | Alasan |
|---|---|
| Policy `CartPolicy` checkout, `PaymentPolicy` initiate/view, `ReviewPolicy` update/moderate, dll. | endpoint fitur belum ada |
| `Gate::readBook` di reader | handler reader masih fixture |
| Invoice/publisher projection | fitur Devina/Dimas |
| Collection query scoping di controller | listing nyata belum dibuat |
| Community authorization | model/schema belum ada |
| Webhook payment | endpoint belum ada |
| File streaming terlindungi | belum ada implementasi |
| Admin role assignment / self-deactivation | requirement belum final |

---

## I. Security limitations

1. D-15: implementasi memutus sesi inactive; konfirmasi produk belum final.
2. D-01: satu role per user.
3. Aset buku prototype masih publik; klaim proteksi file belum ada.
4. Ulasan `removed` masih dapat dilihat penulis (tidak bisa edit).
5. Policy belum dikonsumsi handler fitur — route terlindungi bukan jaminan data nyata aman sampai PIC memanggil policy.
6. CSRF runtime rejection tidak diuji ulang (test env bypass; konfigurasi diperiksa).
7. Concurrency/state transition tetap tanggung jawab business service.
8. Komunitas blocked; tidak ada klaim otorisasi komunitas.

---

## J. Readiness status

**READY FOR B8 WITH NON-BLOCKING OPEN QUESTIONS.**

Role, status akun, approval penerbit, middleware, ownership policy, dan entitlement gate sudah executable dan teruji di MySQL. B8 dapat membuat data development di atas aturan ini. Pertanyaan terbuka (D-15, D-01, D-17, admin role changes, kebijakan ulasan removed, delivery file) tidak memblokir seed tetapi harus tetap dicatat.