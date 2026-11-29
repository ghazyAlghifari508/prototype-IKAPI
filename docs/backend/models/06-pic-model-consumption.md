# B5 / 06 — PIC Model Consumption

Model tersedia ≠ izin runtime. Otorisasi tetap B7 dan kontrak B3.

---

## 1. Matriks

| PIC | Required models | Required relationships | Enums | Read/write responsibility | Missing capability |
|---|---|---|---|---|---|
| **Fadli** | `User`, `BuyerProfile`, `PublisherProfile`, `PublisherVerification` | `User.buyerProfile`, `User.publisherProfile`, `PublisherProfile.verifications`, `User.reviewedPublisherVerifications` | `UserRole`, `AccountStatus`, `PublisherStatus` | tulis profil sendiri; baca identitas | Auth controllers (B6); policy (B7) |
| **Ghazy** | `Cart`, `CartItem`, `Book`, `PublisherProfile`, `Order`, `OrderItem`, `Payment`, `PaymentNotification`, `BookEntitlement`, `PublisherEarning` | `Cart.items`, `CartItem.book`, `Order.buyer/items/payments`, `OrderItem.book/publisherProfile`, `Payment.order/notifications`, `PaymentNotification.payment`, `OrderItem.earning` | `OrderStatus`, `PaymentStatus`, `EarningStatus` | tulis order/payment (fitur); baca cart/book | C-08/C-09/C-10/C-12 (PIC); gateway (PIC) |
| **Falih** | `Cart`, `CartItem`, `Book`, `BookEntitlement`, `Review`, `ReviewReply`, `ReadingProgress`, `Bookmark`, `Category` | `Cart.items`, `Book.categories/reviews/entitlements`, `Review.reply`, `BookEntitlement.book/orderItem` | `EntitlementStatus`, `ReviewStatus`, `BookStatus` | tulis cart/ulasan/progress/bookmark (pemilik) | C-13 provider (Devina); policy (B7) |
| **Dimas** | `PublisherProfile`, `PublisherBankAccount`, `Book`, `OrderItem`, `PublisherEarning`, `Withdrawal`, `ReviewReply`, `Review` | `PublisherProfile.books/bankAccounts/earnings/withdrawals/reviewReplies`, `PublisherEarning.orderItem/withdrawal` | `PublisherStatus`, `BookStatus`, `EarningStatus`, `WithdrawalStatus` | tulis buku/profil/balasan/pengajuan | C-17A dipanggil C-12; fee (D-12) |
| **Devina** | `Order`, `OrderItem`, `Payment`, `BookEntitlement`, `PublisherProfile`, `PublisherVerification`, `AdminAuditLog`, `User` | `Order.items/payments`, `BookEntitlement.user/book/orderItem`, `PublisherProfile.verifications`, `AdminAuditLog.actor` | `OrderStatus`, `PaymentStatus`, `EntitlementStatus`, `AccountStatus`, `PublisherStatus` | tulis entitlement (via C-12)/status akun; baca order/payment | Invoice derived (C-16); policy (B7) |
| **Lydia** | `Book`, `Category`, `Review`, `ContentReport`, `Withdrawal`, `WithdrawalStatusHistory`, `PublisherEarning`, `Event`, `NewsArticle` | `Book.categories`, `ContentReport.reporter/handler`, `Withdrawal.histories/earnings` | `BookStatus`, `ReviewStatus`, `ReportStatus`, `WithdrawalStatus`, `ContentStatus` | tulis moderasi/konten/status pencairan | Komunitas (G-01); policy (B7) |
| **Vayola** | `Book`, `Category`, `PublisherProfile` | `Book.publisherProfile/categories`, `Category.books` | `BookStatus`, `PublisherStatus` | **read-only** | `BookViewHistory` (deferred G-05) |
| **Aprila** | `Order`, `OrderItem`, `BookEntitlement`, `ReadingProgress`, `PublisherEarning`, `Withdrawal`, `Event`, `NewsArticle`, `Book` | `Order.items`, `OrderItem.publisherProfile`, `Withdrawal.publisherProfile` | `OrderStatus`, `WithdrawalStatus`, `ContentStatus` | **read-only** | — |

---

## 2. API kanonik per consumer

```php
// Ghazy — checkout/payment
$cart = Cart::with('items.book.publisherProfile')->where('user_id', $buyerId)->first();
$order = Order::with(['items', 'payments'])->findOrFail($id);
$payment = Payment::withStatus(PaymentStatus::Pending)->where('order_id', $order->id)->latest('id')->first();

// Devina — library/invoice
$entitlement = BookEntitlement::active()->where('user_id', $u)->where('book_id', $b)->first();
$order->load(['items.book', 'payments']); // invoice dari snapshot

// Dimas — finance
$earning = PublisherEarning::forPublisher($publisherId)->available()->sum('net_amount');
$withdrawal = Withdrawal::with(['histories', 'earnings'])->forPublisher($publisherId)->get();

// Falih — reader/review
$owned = BookEntitlement::active()->where('user_id', $u)->pluck('book_id');
$review = Review::visible()->where('book_id', $b)->with('reply')->get();

// Vayola — katalog
$books = Book::published()->with('categories', 'publisherProfile')->paginate();

// Aprila — riwayat
$orders = Order::forBuyer($u)->with('items.book')->latest('created_at')->paginate();
```

---

## 3. Batas

- Tidak ada model untuk komunitas/preferensi/view history (schema tidak ada).
- Tidak ada factory/seeder (B8) — PIC memakai data B4/B8.
- Tidak ada policy (B7) — query scope tidak menggantikan otorisasi.
- Tidak ada business operation (C-09/C-12/C-18) — menjadi tanggung jawab PIC masing-masing.