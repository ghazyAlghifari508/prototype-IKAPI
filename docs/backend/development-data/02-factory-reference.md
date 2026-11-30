# B8 / 02 — Factory Reference

All factories live in `database/factories/` and use the actual models, foreign keys and enum values from B5. Models gained the native `HasFactory` trait only; relationships, casts, fillable lists and enums are untouched.

## 1. Inventory

| Factory | Model | Default state | Available states | Required relationships / notes |
|---|---|---|---|---|
| `UserFactory` | `User` | buyer, active, verified | `buyer()`, `publisher()`, `admin()`, `inactive()`, `suspended()`, `unverified()` | role/status are trusted attributes; factories write them as raw attributes, normal requests cannot |
| `BuyerProfileFactory` | `BuyerProfile` | synthetic phone/address | — | `user_id` defaults to a new buyer |
| `PublisherProfileFactory` | `PublisherProfile` | approved + `approved_at` | `pending()`, `approved()`, `rejected()` | user defaults to a new publisher |
| `PublisherVerificationFactory` | `PublisherVerification` | approved by a new admin | `approved()`, `rejected($reason)` | publisher + reviewer |
| `PublisherBankAccountFactory` | `PublisherBankAccount` | primary BCA account, verified | — | publisher; account fields encrypted by B5 cast |
| `CategoryFactory` | `Category` | unique name + slug | — | — |
| `BookFactory` | `Book` | published | `draft()`, `published()`, `takenDown()`, `archived()`, `discounted($percent)` | publisher defaults to a new approved publisher |
| `CartFactory` | `Cart` | one buyer | — | unique user |
| `CartItemFactory` | `CartItem` | quantity 1 | — | cart + book |
| `OrderFactory` | `Order` | awaiting_payment, empty, zero totals | `awaitingPayment()`, `paid()`, `cancelled()`, `expired()`, `withTotals($subtotal, $discount, $fee)` | buyer; `withTotals()` applies `total = subtotal − discount + fee` |
| `OrderItemFactory` | `OrderItem` | snapshot from attached book | — | order + book; publisher, title, slug, unit price and subtotal are derived from the book. If it created a zero-total shell order it fills that order's totals; explicit positive totals are never overwritten |
| `PaymentFactory` | `Payment` | pending, paid-order total as amount | `pending()`, `paid()`, `failed()`, `expired()`, `cancelled()` | order must have a positive total; `paid()` does **not** mark the order paid or grant anything |
| `PaymentNotificationFactory` | `PaymentNotification` | settlement-shaped synthetic row | — | payment; `signature_verified=false`, `processing_result='seeded'` |
| `BookEntitlementFactory` | `BookEntitlement` | active, no source item | `revoked()` | user + book; connected dataset always supplies a paid `order_item_id` |
| `ReadingProgressFactory` | `ReadingProgress` | position `"0"`, 0% | `started()`, `midway()`, `completed()` | user + book |
| `BookmarkFactory` | `Bookmark` | random page position | — | user + book |
| `ReviewFactory` | `Review` | published, rating 3–5 | `hidden()`, `removed()` | user + book; eligibility is a scenario concern |
| `ReviewReplyFactory` | `ReviewReply` | body | — | publisher is derived from the reviewed book, never arbitrary |
| `ContentReportFactory` | `ContentReport` | pending book report | `forBook()`, `forReview()`, `actioned()`, `dismissed()` | reporter; default target creates a book |
| `AdminAuditLogFactory` | `AdminAuditLog` | random admin action | — | admin actor |
| `PublisherEarningFactory` | `PublisherEarning` | pending, gross from item, fee 0, net = gross − fee | `available()`, `reserved()`, `withdrawn()`, `reversed()` | order item; publisher is derived. Fee 0 is the schema default (D-12 unapproved), not a policy claim |
| `WithdrawalFactory` | `Withdrawal` | requested | `underReview()`, `approved()`, `rejected($reason)`, `completed()` | publisher; snapshot bank fields |
| `WithdrawalStatusHistoryFactory` | `WithdrawalStatusHistory` | requested transition | — | withdrawal |
| `EventFactory` | `Event` | published, starts +7 days | `draft()`, `archived()`, `upcoming()`, `ongoing()`, `past()` | optional creator |
| `NewsArticleFactory` | `NewsArticle` | published 2 days ago | `draft()`, `archived()` | optional author |

## 2. Usage

```php
use App\Models\Book;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;

$buyer = User::factory()->create();

$publisher = \App\Models\PublisherProfile::factory()->approved()->create();
$book = Book::factory()->for($publisher, 'publisherProfile')->create(['price' => 45000]);

$order = Order::factory()->for($buyer, 'buyer')->paid()->withTotals(45000)->create();
$item = \App\Models\OrderItem::factory()->for($order)->for($book)->create();

$payment = Payment::factory()->for($order)->paid()->create(['amount' => $order->total]);

$earning = \App\Models\PublisherEarning::factory()->for($item, 'orderItem')->available()->create();
```

## 3. Guarantees

- Every default record satisfies the schema: required attributes, foreign keys, unique keys, CHECK constraints and enum values.
- Financial defaults never use floats and never generate a total unrelated to an item: `OrderItemFactory` derives money from the book, `PaymentFactory` derives the amount from the order, `PublisherEarningFactory` derives gross from the item and net from gross − fee.
- No factory contacts Midtrans, sends mail, queues a job or performs a payout.
- `PaymentFactory::paid()` and `PublisherEarningFactory::withdrawn()` are persisted states only; complete paid purchase scenarios must explicitly create entitlements and earnings (LibrarySeeder / FinanceSeeder).

## 4. Known limitations

- `OrderFactory` defaults to an empty zero-total order. A realistic order needs `withTotals()` and explicit items. This avoids inventing money that is not tied to items.
- `BookEntitlementFactory`, `ReviewFactory` and `BookmarkFactory` can create any user/book pair; entitlement eligibility and purchase provenance are enforced by the connected dataset and policies, not by the generic factory.
- `PaymentNotificationFactory` does not create a valid gateway signature. It records synthetic development provenance only.
