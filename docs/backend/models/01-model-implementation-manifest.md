# B5 / 01 — Model Implementation Manifest

Fase **B5 (model foundation)**. Schema acuan: B4 (MySQL 8.4, terverifikasi). Tidak ada perubahan migration/schema.

**25 model** = 1 existing (`User`, dimodifikasi) + 24 baru. **12 enum**. Pivot `book_categories` diakses via `belongsToMany` (tanpa model), tabel framework tidak dimodelkan.

---

## 1. Manifest

| # | Model | File | Table | PK | Domain | Owner | Consumers | Timestamps | Status |
|---|---|---|---|---|---|---|---|---|---|
| 1 | `User` | `app/Models/User.php` | `users` | id | Identity | Fadli | semua | both | Modified |
| 2 | `BuyerProfile` | `app/Models/BuyerProfile.php` | `buyer_profiles` | id | Identity | Fadli | Fadli, Devina | both | New |
| 3 | `PublisherProfile` | `app/Models/PublisherProfile.php` | `publisher_profiles` | id | Publisher | Dimas/Devina | semua portal | both | New |
| 4 | `PublisherVerification` | `app/Models/PublisherVerification.php` | `publisher_verifications` | id | Publisher | Devina | Devina, Dimas | both | New |
| 5 | `PublisherBankAccount` | `app/Models/PublisherBankAccount.php` | `publisher_bank_accounts` | id | Publisher | Dimas | Dimas, Lydia | both | New |
| 6 | `Category` | `app/Models/Category.php` | `categories` | id | Catalog | Lydia | Vayola, Dimas | both | New |
| 7 | `Book` | `app/Models/Book.php` | `books` | id | Catalog | Dimas/Vayola | semua | both | New |
| 8 | `Cart` | `app/Models/Cart.php` | `carts` | id | Cart | Falih | Falih, Ghazy | both | New |
| 9 | `CartItem` | `app/Models/CartItem.php` | `cart_items` | id | Cart | Falih | Falih, Ghazy | both | New |
| 10 | `Order` | `app/Models/Order.php` | `orders` | id | Orders | Ghazy | Aprila, Devina, Dimas | both | New |
| 11 | `OrderItem` | `app/Models/OrderItem.php` | `order_items` | id | Orders | Ghazy | semua commerce | both | New |
| 12 | `Payment` | `app/Models/Payment.php` | `payments` | id | Payment | Ghazy | Ghazy, Devina | both | New |
| 13 | `PaymentNotification` | `app/Models/PaymentNotification.php` | `payment_notifications` | id | Payment | Ghazy | Ghazy | **created_at only** | New |
| 14 | `BookEntitlement` | `app/Models/BookEntitlement.php` | `book_entitlements` | id | Library | Devina | Ghazy, Falih, Aprila | both | New |
| 15 | `ReadingProgress` | `app/Models/ReadingProgress.php` | `reading_progress` | id | Reader | Falih | Falih, Aprila | both | New |
| 16 | `Bookmark` | `app/Models/Bookmark.php` | `bookmarks` | id | Reader | Falih | Falih | **created_at only** | New |
| 17 | `Review` | `app/Models/Review.php` | `reviews` | id | Reviews | Falih | Vayola, Dimas, Lydia | both | New |
| 18 | `ReviewReply` | `app/Models/ReviewReply.php` | `review_replies` | id | Reviews | Dimas | Falih, Vayola | both | New |
| 19 | `ContentReport` | `app/Models/ContentReport.php` | `content_reports` | id | Moderation | Lydia | Lydia, Falih | both | New |
| 20 | `AdminAuditLog` | `app/Models/AdminAuditLog.php` | `admin_audit_logs` | id | Moderation | Devina/Lydia | admin | **created_at only** | New |
| 21 | `PublisherEarning` | `app/Models/PublisherEarning.php` | `publisher_earnings` | id | Finance | Dimas | Ghazy, Lydia, Aprila | both | New |
| 22 | `Withdrawal` | `app/Models/Withdrawal.php` | `withdrawals` | id | Finance | Dimas/Lydia | Aprila | both | New |
| 23 | `WithdrawalStatusHistory` | `app/Models/WithdrawalStatusHistory.php` | `withdrawal_status_histories` | id | Finance | Lydia | Dimas, Aprila | **created_at only** | New |
| 24 | `Event` | `app/Models/Event.php` | `events` | id | Content | Lydia | Aprila | both | New |
| 25 | `NewsArticle` | `app/Models/NewsArticle.php` | `news_articles` | id | Content | Lydia | Aprila | both | New |

Explicit `$table` hanya pada `ReadingProgress` (`reading_progress`); model lain mengikuti konvensi plural yang diverifikasi cocok dengan B4.

---

## 2. Tabel tanpa model

| Table | Perlakuan | Alasan |
|---|---|---|
| `book_categories` | Pivot `belongsToMany` dengan `withPivot('is_primary')->withTimestamps()` | Tidak memiliki behavior/cast sendiri |
| `password_reset_tokens` | Framework (broker Laravel) | Bukan entitas bisnis; B6 memakai broker standar |
| `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `migrations` | Framework | Tidak ada consumer model |

---

## 3. Model deferred / blocked

| Entity | Status | Alasan |
|---|---|---|
| `ReadingPreference` / `ReadingPreferenceCategory` | **Tidak dibuat** | Tabel provisional, tidak ada PIC (G-09) |
| `Community`, `CommunityMember`, `CommunityTopic`, `CommunityReply` | **Tidak dibuat** | Tabel blocked, tanpa PIC (G-01) |
| `BookViewHistory` | **Tidak dibuat** | Deferred (G-05) |
| `EventRegistration` | **Tidak dibuat** | Deferred (BR-43) |
| `Invoice`, `PurchaseHistory` | **Tidak dibuat** | Derived dari `orders`/`order_items` (D-08) |

---

## 4. Ringkasan teknis

| Item | Nilai |
|---|---|
| Model classes | 25 |
| Relation methods | **73** (dengan PHPDoc generik) |
| Shared enums | **12** |
| Reusable scopes | **18** |
| Global scopes | 0 |
| SoftDeletes | 0 (schema tidak punya `deleted_at`) |
| Model events/observers | 0 (tidak ada side effect bisnis) |
| Custom casts | 0 (native Eloquent + enum + encrypted + array) |