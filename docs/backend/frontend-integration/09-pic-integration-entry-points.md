# B9 / 09 — PIC Integration Entry Points

Only actual paths are listed. No feature handler is claimed implemented.

## Fadli — UC-01/02/03/26/28/29

| Item | Actual path |
|---|---|
| Login page | `Auth\LoginPageController@show` → `auth-demo.login`; `GET /masuk` |
| Register page | `Auth\RegisterPageController@show` → `auth-demo.register`; `GET /daftar` |
| Password reset page | `Auth\PasswordResetPageController@show`; `GET /lupa-kata-sandi` |
| Verification page | `Auth\EmailVerificationPageController@show`; `GET /verifikasi-email` |
| Onboarding | `Auth\OnboardingPageController@show`; `GET /onboarding` |
| Login/logout submit | `Auth\LoginController@store|destroy` (B6, unchanged) |
| Profile/settings | `Account\ProfilePageController@show|settings` |
| Help/chatbot | `Account\HelpPageController@show|chatbot` |
| Publisher status page | `Publisher\StatusPageController@show` |
| Routes | `routes/web/auth.php`, `routes/web/account.php` |
| Models | `User`, `BuyerProfile`, `PublisherProfile`, `PublisherVerification` |
| Policies | `UserPolicy` |
| Shared JS | `shared/http.js`, `shared/form-errors.js`, `shared/notifications.js`, `shared/session-context.js` |
| Remaining | POST register/reset/verification/profile update; real profile data; onboarding persistence |

## Ghazy — UC-11..16

| Item | Actual path |
|---|---|
| Cart page composition | `Cart\CartPageController@index` → `buyer.checkout.cart` |
| Cart partial | `partials/buyer/cart/items.blade.php` (Falih) |
| Checkout summary/CTA | `partials/buyer/cart/summary.blade.php` |
| Payment overlay | `partials/buyer/checkout/payment-modal.blade.php` |
| Cart JS (handoff producer) | `resources/js/ikapi/cart/cart.js` |
| Checkout JS (consumer) | `resources/js/ikapi/checkout/checkout.js` |
| Payment JS | `resources/js/ikapi/checkout/payment.js` |
| Routes | `routes/web/cart.php`; proposed contracts in B3 `contracts/cart-checkout.md`, `checkout-orders.md`, `payment-gateway.md` |
| Models | `Cart`, `CartItem`, `Order`, `OrderItem`, `Payment`, `PaymentNotification` |
| Policies | `CartPolicy`, `OrderPolicy`, `PaymentPolicy` |
| Seed | B8 COM-01..COM-10, CART-01..04/06 |
| Remaining | checkout endpoint/service, Midtrans, webhook, fulfillment, retry, order pages, real totals |

## Falih — UC-07/09/10/18/19/20

| Item | Actual path |
|---|---|
| Cart page/JS | `Cart\CartPageController@index`, `ikapi/cart/cart.js` |
| Cart items partial | `partials/buyer/cart/items.blade.php` |
| Reader | `Reader\ReaderPageController@show`; `GET /akun/perpustakaan/{book}/baca` |
| Review history | `Reviews\ReviewHistoryPageController@index` |
| Reader/review JS | `ikapi/p6/reader/reader.js`, `ikapi/p6/reviews/index.js` |
| Models | `Cart`, `CartItem`, `BookEntitlement`, `ReadingProgress`, `Bookmark`, `Review`, `ReviewReply` |
| Policies | `CartPolicy`, `BookPolicy` (`bookmark`, `review`), `BookEntitlementPolicy`, `BookmarkPolicy`, `ReadingProgressPolicy`, `ReviewPolicy` |
| Seed | CART, LIB-01..09, REV-01..05 |
| Remaining | cart C-07/C-08, entitlement-backed reader, progress/bookmark/review mutations |

## Dimas — UC-30/31/32/35/36/38

| Item | Actual path |
|---|---|
| Publisher dashboard | `Publisher\DashboardController@index` |
| Books page | `Publisher\BookPageController@index` |
| Orders page | `Publisher\OrderPageController@index` |
| Finance page | `Publisher\FinancePageController@index` |
| Reviews page | `Publisher\ReviewPageController@index` |
| Settings | `Publisher\ProfileSettingsPageController@index` |
| Shared publisher data | `Publisher\Concerns\ProvidesPublisherPageData` |
| Routes | `routes/web/publisher.php` |
| Models | `PublisherProfile`, `PublisherBankAccount`, `Book`, `OrderItem`, `PublisherEarning`, `Withdrawal`, `ReviewReply` |
| Policies | `PublisherProfilePolicy`, `PublisherBankAccountPolicy`, `BookPolicy`, `PublisherEarningPolicy`, `WithdrawalPolicy`, `ReviewReplyPolicy` |
| Seed | PUB-01..06, FIN, WDR |
| Remaining | book CRUD/publish, bank/profile update, sales queries, withdrawal request, review reply |

## Devina — UC-22/23/39/40/41

| Item | Actual path |
|---|---|
| Invoice page | `Publisher\InvoicePageController@show` |
| Library page | `Library\LibraryPageController@index` |
| Admin login page | `Admin\AuthPageController@show` (submit = shared B6 `portal=admin`) |
| Admin users page | `Admin\UserPageController@index` |
| Admin dashboard | `Admin\DashboardController@index` |
| Models | `User`, `PublisherProfile`, `PublisherVerification`, `BookEntitlement`, `Order`, `OrderItem`, `Payment`, `Withdrawal` |
| Policies | `UserPolicy`, `PublisherProfilePolicy`, `PublisherVerificationPolicy`, `BookEntitlementPolicy`, `WithdrawalPolicy` |
| Seed | ACC-ADMIN, PUB-05/06, paid COM, LIB |
| Remaining | invoice derive/render, real library query, publisher approve/reject, account status update |

## Lydia — UC-42..46

| Item | Actual path |
|---|---|
| Admin catalog | `Admin\CatalogPageController@index` |
| Review moderation | `Admin\ReviewModerationPageController@index` |
| Monitoring | `Admin\MonitoringPageController@index` |
| Payouts | `Admin\PayoutPageController@index` |
| Communities | `Admin\CommunityPageController@index` |
| Discussion moderation | `Admin\CommunityPageController@discussionModeration` |
| Public agenda | `Content\AgendaController@index|show` |
| Models | `Category`, `Book`, `Review`, `ContentReport`, `Withdrawal`, `WithdrawalStatusHistory`, `PublisherEarning`, `Event`, `NewsArticle` |
| Policies | `BookPolicy`, `ReviewPolicy`, `ContentReportPolicy`, `WithdrawalPolicy`, `EventPolicy`, `NewsArticlePolicy`, `CategoryPolicy` |
| Seed | MOD, WDR, AGD, NEWS |
| Remaining | take-down/restore, review hide/remove, withdrawal process, agenda/news CRUD; community blocked |

## Vayola — UC-04/05/06/08/21/27

| Item | Actual path |
|---|---|
| Home | `Catalog\HomeController@index` |
| Catalog | `Catalog\CatalogController@index` |
| Detail | `Catalog\BookController@show` |
| Preview | `Catalog\BookController@preview` |
| Route file | `routes/web/catalog.php` |
| Models | `Book`, `Category`, `PublisherProfile` (read) |
| Policies | `BookPolicy`, `CategoryPolicy` |
| Seed | CAT-01..04, BOOK-01..16 |
| Remaining | DB-backed listing/search/filter/pagination/detail/preview; viewing history deferred (D-30) |

## Aprila — UC-17/24/25/33/34/37

| Item | Actual path |
|---|---|
| Purchase history | `Orders\OrderHistoryPageController@index` |
| Library listing | `Library\LibraryPageController@index` |
| Public agenda | `Content\AgendaController@index|show` |
| Publisher orders | `Publisher\OrderPageController@index` |
| Publisher finance status | `Publisher\FinancePageController@index` |
| Models | `Order`, `OrderItem`, `BookEntitlement`, `ReadingProgress`, `PublisherEarning`, `Withdrawal`, `Event`, `NewsArticle`, `Book` |
| Policies | `OrderPolicy`, `BookEntitlementPolicy`, `OrderItemPolicy`, `PublisherEarningPolicy`, `WithdrawalPolicy` |
| Seed | paid COM, LIB, WDR, AGD, NEWS |
| Remaining | real order/library/content queries, publisher incoming-order projection, withdrawal status views |

## Community / unassigned

- Routes: `routes/web/community.php`; controller `Community\CommunityController` (moved, behavior unchanged).
- No schema/owner; no business logic added. Shared admin layout/auth is foundation-owned.
