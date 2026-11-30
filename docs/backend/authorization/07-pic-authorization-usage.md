# B7 / 07 — PIC Authorization Usage

Gunakan middleware + policy/gate yang ada. **Jangan** membuat role check, ownership check, atau permission system sendiri.

---

## 1. Kode dasar

```php
$user = $request->user();                    // App\Models\User (guard web)

// Role sudah dijaga middleware; jangan duplikasi string check.
Route::middleware(['auth', 'active'])->group(function () { /* buyer pages */ });
Route::middleware(['auth', 'role:publisher', 'publisher.approved'])->group(function () { /* portal */ });
Route::middleware(['auth', 'role:admin'])->group(function () { /* admin */ });

// Resource authorization
$user->can('update', $book);                 // BookPolicy::update
Gate::authorize('readBook', $book);          // entitlement aktif
$user->can('viewForPublisher', $order);      // OrderPolicy
$user->can('create', [Withdrawal::class, $publisherProfile]);

// Authorized query (wajib untuk listing)
Order::forBuyer($user->id)->paginate();
Book::ownedBy($publisher->id)->get();
PublisherEarning::forPublisher($publisher->id)->available()->sum('net_amount');
```

Jangan memakai: `request('user_id')`, `request('publisher_id')`, role/status dari body, localStorage, atau menyembunyikan tombol sebagai pengaman.

---

## 2. Matriks PIC

| PIC | Middleware route | Policy/Gate | Relasi ownership | Kapabilitas tersedia | Sisa pekerjaan |
|---|---|---|---|---|---|
| **Fadli** | `auth`, `active` (profil); `guest` (login/daftar/lupa) | `UserPolicy` view/update | `users.id`, `buyerProfile` | profil sendiri, identitas server | registrasi/reset/verifikasi; panggil policy di handler |
| **Ghazy** | `auth`, `active` (cart/checkout nanti) | `CartPolicy` view/update/checkout, `OrderPolicy` view, `PaymentPolicy` view/initiate | cart.user_id, order.buyer_user_id, payment→order | checkout/order/payment ownership | checkout controller, state/idempotensi; webhook trust boundary |
| **Falih** | `auth`, `active` (cart/library/reviews) | `BookPolicy` bookmark/review, `BookmarkPolicy`, `ReadingProgressPolicy`, `BookEntitlementPolicy`, Gate `readBook` | user_id, entitlement user+book | akses reader/library, kepemilikan catatan | panggil gate di reader/handler; entitlement fulfillment (Devina) |
| **Dimas** | `auth`, `role:publisher`, `publisher.approved` | `BookPolicy`, `PublisherProfilePolicy`, `PublisherBankAccountPolicy`, `PublisherEarningPolicy`, `WithdrawalPolicy`, `ReviewReplyPolicy` | publisher_profile_id, user→publisherProfile | kelola buku/keuangan/balasan milik sendiri | panggil policy + projection item; verifikasi bank (fitur) |
| **Devina** | `auth`, `role:admin`; `auth` (status page) | `UserPolicy` manageStatus, `PublisherVerificationPolicy`, `BookEntitlementPolicy`, `OrderPolicy` view | admin + relasi target | approve publisher, status akun, invoice read | workflow approval/status; panggil policy |
| **Lydia** | `auth`, `role:admin` | `ReviewPolicy` moderate, `ContentReportPolicy`, `WithdrawalPolicy` process, `EventPolicy`, `NewsArticlePolicy`, `CategoryPolicy`, `BookPolicy` moderate | admin | moderasi/konten/pencairan | workflow moderasi; audit C-25 |
| **Vayola** | publik; `auth` bila personalisasi | `BookPolicy` view, `CategoryPolicy` viewAny | published status | katalog publik | `BookViewHistory` (deferred) |
| **Aprila** | `auth`, `active` (riwayat), `role:publisher`? tidak—read-only | `OrderPolicy` view/viewAny, `BookEntitlementPolicy` viewAny, `WithdrawalPolicy` viewAny | buyer/publisher relasi | listing ter-scope | query scoping + policy di handler |

---

## 3. Referensi khusus Ghazy

```php
// Cart milik user
$cart = Cart::where('user_id', $request->user()->id)->firstOrFail();
Gate::authorize('checkout', $cart);

// Order milik user
$order = Order::findOrFail($id);
Gate::authorize('view', $order);

// Payment milik user (via order)
$payment = Payment::with('order')->findOrFail($paymentId);
Gate::authorize('initiate', $payment);

// Publisher tidak boleh melihat item penerbit lain
Gate::authorize('view', $orderItem);          // OrderItemPolicy
Gate::authorize('viewForPublisher', $order);  // hanya bila ada item sendiri
```

Webhook: jangan gunakan session buyer; verifikasi signature gateway + rekonsiliasi status; jangan buat pengecualian CSRF sebelum endpoint ada.

---

## 4. Larangan

- Jangan membuat middleware/policy baru yang menduplikasi yang sudah ada.
- Jangan menaruh transisi status di policy.
- Jangan menganggap `auth`/role cukup untuk ownership.
- Jangan menganggap route binding cukup; panggil policy.
- Jangan memberi admin akses blanket.
- Jangan memakai demo/localStorage untuk permission.