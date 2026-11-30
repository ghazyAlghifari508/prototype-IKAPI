# B3 / 03 — Folder Structure & Controller Transition

Design-only. Struktur target; tidak ada file yang dipindah/dibuat pada B3.

---

## 1. Struktur target (hanya folder yang punya tanggung jawab nyata)

```text
app/
├── Actions/
│   └── Checkout/
│       └── CreateOrderFromCart.php          [Ghazy]
├── Services/
│   ├── Payment/
│   │   ├── InitiatePayment.php              [Ghazy]
│   │   └── HandlePaymentNotification.php    [Ghazy]
│   ├── Fulfillment/
│   │   └── FinalizeVerifiedPayment.php      [Ghazy]
│   ├── Library/
│   │   └── GrantEntitlement.php             [Devina]
│   └── Finance/
│       ├── RecordPublisherEarnings.php      [Dimas]
│       └── WithdrawalWorkflow.php           [Dimas/Lydia]
├── Contracts/
│   └── Payment/
│       ├── PaymentGateway.php               [Ghazy]        (satu-satunya interface)
│       └── FakePaymentGateway.php           [Ghazy]        (dev/test saja)
├── Enums/                                   [B5: status final B2]
│   ├── UserRole.php, UserStatus.php, PublisherStatus.php
│   ├── BookStatus.php, OrderStatus.php, PaymentStatus.php
│   ├── EntitlementStatus.php, WithdrawalStatus.php, ReviewStatus.php
├── Http/
│   ├── Controllers/
│   │   ├── Auth/                            [Fadli]
│   │   ├── Account/                         [Fadli]
│   │   ├── Catalog/                         [Vayola baca, Dimas tulis via Publisher]
│   │   ├── Cart/                            [Falih]
│   │   ├── Checkout/                        [Ghazy]
│   │   ├── Orders/                          [Ghazy]
│   │   ├── Library/                         [Devina]
│   │   ├── Reader/                          [Falih]
│   │   ├── Reviews/                         [Falih]
│   │   ├── Publisher/                       [Dimas]
│   │   ├── Admin/                           [Devina/Lydia]
│   │   └── Community/                       [unassigned — provisional]
│   ├── Requests/{Auth,Account,Cart,Checkout,Publisher,Admin,Review}/
│   └── Middleware/
│       ├── EnsureAccountActive.php          [B6/B7]
│       └── EnsurePublisherApproved.php      [B7]
├── Models/                                  [B5, 31 model bisnis]
├── Policies/                                [B7]
│   ├── BookPolicy.php, OrderPolicy.php, EntitlementPolicy.php,
│   ├── ReviewPolicy.php, WithdrawalPolicy.php, CommunityPolicy.php
└── Support/
    ├── Fixtures.php                         [existing — transisi, dihapus per fitur]
    └── AuditLogger.php                      [Devina/Lydia, shared kecil]

routes/
├── web.php                                  [central include]
└── web/
    ├── auth.php, account.php, catalog.php, cart.php,
    ├── checkout.php, payment.php, orders.php, library.php,
    ├── publisher.php, admin.php, content.php, community.php

resources/views/                             [dipertahankan; partial baru min. yang disepakati B9]
resources/js/ikapi/                          [modul existing; pemisahan cart/payment di B9]
```

### Aturan struktur
- Tidak ada folder kosong; folder dibuat saat komponennya dikerjakan.
- Tidak ada `Repositories/` (tidak ada kebutuhan).
- Tidak ada `DTO/` global; data mengalir lewat array tervalidasi/Model.
- Service hanya 7 kelas di atas (+ interface `PaymentGateway`, fake, dan helper audit); sisanya controller + model.

---

## 2. Transisi controller existing

| Current file | Current responsibility | Target module | Proposed change | Target phase | PIC |
|---|---|---|---|---|---|
| `AuthDemoController.php` (6 method: login, register, forgotPassword, verifyEmail, onboarding, publisherStatus) | Halaman demo auth | `Auth\{Login,Register,PasswordReset,EmailVerification,Onboarding}Controller`, `Publisher\StatusController` | Ganti handler demo → handler nyata; URL & nama route dipertahankan | PIC Fadli (setelah B6) | Fadli |
| `BuyerPagesController.php` (11 method) | Akun, cart, orders, library, reader, reviews, agenda, help | `Account\ProfileController`, `Cart\CartController`, `Orders\OrderController`, `Library\LibraryController`, `Reader\ReaderController`, `Reviews\ReviewController`, `Content\AgendaController`, `Account\HelpController` | Pecah per domain; method `cart` → Cart, `orders` → Orders, dst. | B9 (kerangka) + PIC masing-masing | Fadli/Falih/Ghazy/Devina/Aprila |
| `PublisherController.php` (7 view + 2 alias) | Portal penerbit | `Publisher\{Dashboard,Book,Order,Finance,Review,Profile,Invoice}Controller` + alias login/register | Pecah; alias tetap redirect | PIC Dimas (invoice: Devina) | Dimas, Devina |
| `AdminController.php` (9 method) | Portal admin | `Admin\{Dashboard,User,Catalog,ReviewModeration,Monitoring,Payout,Content,Community,DiscussionModeration,Auth}Controller` | Pecah per tanggung jawab | PIC Devina/Lydia | Devina, Lydia |
| `CommunityController.php` (5 method) | Komunitas | `Community\CommunityController` (+ TopicController bila perlu) | Ditahan sampai owner ditetapkan | **Deferred (G-01)** | unassigned |
| Closure routes (`/`, `/katalog`, `/buku/{slug}`, `/buku/{slug}/cuplikan`, 6 `ui/*`) | Katalog publik + proof pages | `Catalog\HomeController`, `Catalog\CatalogController`, `Catalog\BookController`; `ui/*` dibiarkan | Pindah ke controller saat integrasi katalog; URL/nama tetap | PIC Vayola (katalog) | Vayola |

**Yang harus dipertahankan:** semua URL (`/katalog`, `/masuk`, `/penerbit/buku`, …) dan nama route existing (`books.index`, `login`, `publisher.books`, …). Lihat doc 04.

**Yang tidak dipindahkan:** halaman proof `ui/*` dan `foundation` (bukan produk).

---

## 3. Prinsip pemisahan

| Prinsip | Alasan (bukti B1) |
|---|---|
| Satu controller = satu domain/tanggung jawab | `BuyerPagesController` 11 method milik 5 PIC (B1 `10`) |
| View tidak dipindah saat memecah controller | Menghindari regresi visual; view dipertahankan |
| Cart & checkout dipisah di level controller + service | Satu file `cart.blade.php`/`cart.js` dua PIC (B1 `10`) |
| Admin dipisah per tanggung jawab | `AdminController` 9 method milik Devina & Lydia |
| Tidak ada pemisahan kosmetik | B3 §8.2: refactor hanya bila mengurangi konflik/ownership |

---

## 4. Migration path controller (tidak dieksekusi di B3)

```text
B6/B7: Auth foundation + middleware    → Auth/Account controller siap
B9:    route files + controller skeleton → nama route/URL tetap, handler sementara
PIC:   implementasi business logic per controller
```

Tidak ada controller yang dihapus sebelum PIC-nya selesai; controller lama menjadi pembungkus sementara sampai handler baru teruji.