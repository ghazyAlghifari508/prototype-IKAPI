# B5 / 02 — Relationship Reference

73 relationship method, seluruhnya berdasar FK B4. Cardinality mengikuti B2 `05`. `nullable` = foreign key nullable (relationship dapat `null`).

---

## 1. Inventory

| Model | Method | Type | Related | FK | Local key | Nullable | Consumers |
|---|---|---|---|---|---|---|---|
| User | `buyerProfile` | hasOne | BuyerProfile | user_id | id | ya (belum ada profil) | Fadli |
| User | `publisherProfile` | hasOne | PublisherProfile | user_id | id | ya | Dimas/Devina |
| User | `cart` | hasOne | Cart | user_id | id | ya | Falih |
| User | `orders` | hasMany | Order | buyer_user_id | id | — | Aprila/Ghazy |
| User | `entitlements` | hasMany | BookEntitlement | user_id | id | — | Devina/Falih |
| User | `reviews` | hasMany | Review | user_id | id | — | Falih |
| User | `contentReports` | hasMany | ContentReport | reporter_user_id | id | — | Lydia |
| User | `reviewedPublisherVerifications` | hasMany | PublisherVerification | reviewed_by_user_id | id | — | Devina |
| User | `reviewedWithdrawals` | hasMany | Withdrawal | reviewed_by_user_id | id | — | Lydia |
| BuyerProfile | `user` | belongsTo | User | user_id | id | tidak | Fadli |
| PublisherProfile | `user` | belongsTo | User | user_id | id | tidak | Dimas |
| PublisherProfile | `verifications` | hasMany | PublisherVerification | publisher_profile_id | id | — | Devina |
| PublisherProfile | `bankAccounts` | hasMany | PublisherBankAccount | publisher_profile_id | id | — | Dimas |
| PublisherProfile | `books` | hasMany | Book | publisher_profile_id | id | — | Vayola/Dimas |
| PublisherProfile | `orderItems` | hasMany | OrderItem | publisher_profile_id | id | — | Dimas/Aprila |
| PublisherProfile | `earnings` | hasMany | PublisherEarning | publisher_profile_id | id | — | Dimas |
| PublisherProfile | `withdrawals` | hasMany | Withdrawal | publisher_profile_id | id | — | Dimas/Lydia |
| PublisherProfile | `reviewReplies` | hasMany | ReviewReply | publisher_profile_id | id | — | Dimas |
| PublisherVerification | `publisherProfile` | belongsTo | PublisherProfile | publisher_profile_id | id | tidak | Devina |
| PublisherVerification | `reviewer` | belongsTo | User | reviewed_by_user_id | id | tidak | Devina |
| PublisherBankAccount | `publisherProfile` | belongsTo | PublisherProfile | publisher_profile_id | id | tidak | Dimas |
| Category | `books` | belongsToMany | Book | pivot book_categories | id | — | Vayola |
| Book | `publisherProfile` | belongsTo | PublisherProfile | publisher_profile_id | id | tidak | semua |
| Book | `categories` | belongsToMany | Category | pivot, `withPivot(is_primary)` | id | — | Vayola |
| Book | `cartItems` | hasMany | CartItem | book_id | id | — | Falih |
| Book | `orderItems` | hasMany | OrderItem | book_id | id | — | Ghazy |
| Book | `entitlements` | hasMany | BookEntitlement | book_id | id | — | Devina |
| Book | `readingProgress` | hasMany | ReadingProgress | book_id | id | — | Falih |
| Book | `bookmarks` | hasMany | Bookmark | book_id | id | — | Falih |
| Book | `reviews` | hasMany | Review | book_id | id | — | Falih/Vayola |
| Cart | `user` | belongsTo | User | user_id | id | tidak | Falih |
| Cart | `items` | hasMany | CartItem | cart_id | id | — | Falih/Ghazy |
| CartItem | `cart` | belongsTo | Cart | cart_id | id | tidak | Falih |
| CartItem | `book` | belongsTo | Book | book_id | id | tidak | Ghazy |
| Order | `buyer` | belongsTo | User | buyer_user_id | id | tidak | Aprila/Devina |
| Order | `items` | hasMany | OrderItem | order_id | id | — | semua commerce |
| Order | `payments` | hasMany | Payment | order_id | id | — | Ghazy/Devina |
| OrderItem | `order` | belongsTo | Order | order_id | id | tidak | semua |
| OrderItem | `book` | belongsTo | Book | book_id | id | tidak | — |
| OrderItem | `publisherProfile` | belongsTo | PublisherProfile | publisher_profile_id | id | tidak | Dimas |
| OrderItem | `entitlements` | hasMany | BookEntitlement | order_item_id | id | FK nullable | Devina |
| OrderItem | `earning` | hasOne | PublisherEarning | order_item_id | id | ya (belum ada) | Dimas |
| OrderItem | `reviews` | hasMany | Review | order_item_id | id | FK nullable | Falih |
| Payment | `order` | belongsTo | Order | order_id | id | tidak | Ghazy |
| Payment | `notifications` | hasMany | PaymentNotification | payment_id | id | FK nullable | Ghazy |
| PaymentNotification | `payment` | belongsTo | Payment | payment_id | id | **ya** | Ghazy |
| BookEntitlement | `user` | belongsTo | User | user_id | id | tidak | Devina |
| BookEntitlement | `book` | belongsTo | Book | book_id | id | tidak | Falih |
| BookEntitlement | `orderItem` | belongsTo | OrderItem | order_item_id | id | **ya** | Devina |
| ReadingProgress | `user` | belongsTo | User | user_id | id | tidak | Aprila |
| ReadingProgress | `book` | belongsTo | Book | book_id | id | tidak | Falih |
| Bookmark | `user` | belongsTo | User | user_id | id | tidak | Falih |
| Bookmark | `book` | belongsTo | Book | book_id | id | tidak | Falih |
| Review | `user` | belongsTo | User | user_id | id | tidak | Vayola |
| Review | `book` | belongsTo | Book | book_id | id | tidak | Vayola |
| Review | `orderItem` | belongsTo | OrderItem | order_item_id | id | **ya** | Falih |
| Review | `reply` | hasOne | ReviewReply | review_id | id | ya | Dimas |
| ReviewReply | `review` | belongsTo | Review | review_id | id | tidak | Falih |
| ReviewReply | `publisherProfile` | belongsTo | PublisherProfile | publisher_profile_id | id | tidak | Dimas |
| ContentReport | `reporter` | belongsTo | User | reporter_user_id | id | tidak | Lydia |
| ContentReport | `handler` | belongsTo | User | handled_by_user_id | id | **ya** | Lydia |
| AdminAuditLog | `actor` | belongsTo | User | actor_user_id | id | tidak | admin |
| PublisherEarning | `publisherProfile` | belongsTo | PublisherProfile | publisher_profile_id | id | tidak | Dimas |
| PublisherEarning | `orderItem` | belongsTo | OrderItem | order_item_id | id | tidak | Ghazy |
| PublisherEarning | `withdrawal` | belongsTo | Withdrawal | withdrawal_id | id | **ya** | Dimas/Lydia |
| Withdrawal | `publisherProfile` | belongsTo | PublisherProfile | publisher_profile_id | id | tidak | Dimas |
| Withdrawal | `reviewer` | belongsTo | User | reviewed_by_user_id | id | **ya** | Lydia |
| Withdrawal | `histories` | hasMany | WithdrawalStatusHistory | withdrawal_id | id | — | Aprila |
| Withdrawal | `earnings` | hasMany | PublisherEarning | withdrawal_id | id | — | Dimas |
| WithdrawalStatusHistory | `withdrawal` | belongsTo | Withdrawal | withdrawal_id | id | tidak | Aprila |
| WithdrawalStatusHistory | `actor` | belongsTo | User | actor_user_id | id | **ya** | Lydia |
| Event | `creator` | belongsTo | User | created_by_user_id | id | **ya** | Lydia |
| NewsArticle | `author` | belongsTo | User | author_user_id | id | **ya** | Lydia |

---

## 2. Hubungan yang sengaja tidak dibuat

| Kandidat | Alasan |
|---|---|
| `Order::payment()` (singular) | Satu order memiliki banyak attempt; singular ambigu (B5 §14.2) |
| `Order::latestPayment()` | Semantik “latest ≠ successful”; ditunda ke fitur pembayaran |
| `Review → reports` (morph) | `content_reports.target_type` menyimpan nilai literal, bukan class; tidak ada morph map |
| `User → bookmarks/readingProgress` | Diakses lewat `Book`/query langsung; menghindari model gemuk |
| `Publisher → reviews` | Jalur tidak langsung (lewat `books`); query di feature |
| `Invoice`, `PurchaseHistory` | Derived (D-08) |

---

## 3. Contoh penggunaan (eager loading)

```php
Order::query()->with(['buyer', 'items.book', 'payments'])->findOrFail($id);
PublisherEarning::query()->with('orderItem.book')->forPublisher($publisherId)->get();
Book::query()->with('categories')->published()->paginate();
Review::query()->with('reply')->visible()->where('book_id', $bookId)->get();
PublisherProfile::query()->with('bankAccounts')->findOrFail($id);
```

Tidak ada `$with` global; projection ditentukan consumer (B5 §26).