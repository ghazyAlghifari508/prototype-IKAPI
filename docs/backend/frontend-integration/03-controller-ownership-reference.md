# B9 / 03 — Controller Ownership Reference

Controllers below were extracted mechanically: same view, same view data contract, same 404/redirect behavior. No business logic was added.

## 1. Buyer / public mapping

| Previous controller/method | New controller/method | Route | View | Owner PIC |
|---|---|---|---|---|
| closure `/` | `Catalog\HomeController@index` | `home` | `buyer.home` | Vayola |
| closure `/katalog` | `Catalog\CatalogController@index` | `books.index` | `buyer.catalog.index` | Vayola |
| closure `/buku/{book}` | `Catalog\BookController@show` | `books.show` | `buyer.books.show` | Vayola |
| closure `/buku/{book}/cuplikan` | `Catalog\BookController@preview` | `books.preview` | `buyer.books.preview` | Vayola |
| `BuyerPagesController@profile` | `Account\ProfilePageController@show` | `profile.show` | `buyer.account.profile` | Fadli |
| `BuyerPagesController@settings` | `Account\ProfilePageController@settings` | `profile.settings` | `buyer.account.settings` | Fadli |
| `BuyerPagesController@help` | `Account\HelpPageController@show` | `help` | `buyer.account.help` | Fadli |
| `BuyerPagesController@chatbot` | `Account\HelpPageController@chatbot` | `help.chatbot` | `buyer.help.chatbot` | Fadli |
| `BuyerPagesController@cart` | `Cart\CartPageController@index` | `cart` | `buyer.checkout.cart` | Falih |
| `BuyerPagesController@orders` | `Orders\OrderHistoryPageController@index` | `orders` | `buyer.orders.index` | Aprila |
| `BuyerPagesController@library` | `Library\LibraryPageController@index` | `library` | `buyer.library.index` | Devina |
| `BuyerPagesController@reader` | `Reader\ReaderPageController@show` | `reader` | `buyer.reader.show` | Falih |
| `BuyerPagesController@reviews` | `Reviews\ReviewHistoryPageController@index` | `reviews` | `buyer.reviews.index` | Falih |
| `BuyerPagesController@agenda` | `Content\AgendaController@index` | `agenda` | `buyer.agenda.index` | Lydia/Aprila |
| `BuyerPagesController@agendaShow` | `Content\AgendaController@show` | `agenda.show` | `buyer.agenda.show` | Lydia/Aprila |

View data contracts preserved: `home`, `catalog`, `book`, `preview`, `orders`, `reviews`, `faqs`, `agenda`, `event`, `eventId`, `events`.

## 2. Authentication mapping

| Previous | New | Route | View / behavior | Owner |
|---|---|---|---|---|
| `AuthDemoController@login` | `Auth\LoginPageController@show` | `login` | `auth-demo.login` | Fadli |
| `AuthDemoController@register` | `Auth\RegisterPageController@show` | `register` | `auth-demo.register` | Fadli |
| `AuthDemoController@forgotPassword` | `Auth\PasswordResetPageController@show` | `password.request` | `auth-demo.forgot-password` | Fadli |
| `AuthDemoController@verifyEmail` | `Auth\EmailVerificationPageController@show` | `verification.notice` | `auth-demo.verify-email` | Fadli |
| `AuthDemoController@onboarding` | `Auth\OnboardingPageController@show` | `onboarding` | `auth-demo.onboarding` | Fadli |
| `AuthDemoController@publisherStatus` | `Publisher\StatusPageController@show` | `publisher.status` | `auth-demo.publisher-status` | Fadli/Devina |
| `PublisherController@loginAlias` | `Auth\PublisherAuthAliasController@login` | `publisher.login` | 302 → `login?role=publisher` | Fadli |
| `PublisherController@registerAlias` | `Auth\PublisherAuthAliasController@register` | `publisher.register` | 302 → `register?role=publisher` | Fadli |

The real B6 submit endpoints stay in `Auth\LoginController` (`store`, `destroy`).

## 3. Publisher mapping

| Previous | New | Route | View | Owner |
|---|---|---|---|---|
| `PublisherController@dashboard` | `Publisher\DashboardController@index` | `publisher.dashboard` | `publisher.dashboard` | Dimas |
| `@books` | `Publisher\BookPageController@index` | `publisher.books` | `publisher.books` | Dimas |
| `@orders` | `Publisher\OrderPageController@index` | `publisher.orders` | `publisher.orders` | Dimas/Aprila |
| `@finance` | `Publisher\FinancePageController@index` | `publisher.payouts` | `publisher.finance` | Dimas |
| `@reviews` | `Publisher\ReviewPageController@index` | `publisher.reviews` | `publisher.reviews` | Dimas |
| `@settings` | `Publisher\ProfileSettingsPageController@index` | `publisher.settings` | `publisher.settings` | Dimas |
| `@invoice` | `Publisher\InvoicePageController@show` | `publisher.invoice` | `publisher.invoice` | Devina/Dimas |

Shared page data (`publisher`, `profile`) lives in `Publisher\Concerns\ProvidesPublisherPageData`; it is a fixture presentation contract, not a finance calculation.

## 4. Administrator mapping

| Previous | New | Route | View | Owner |
|---|---|---|---|---|
| `AdminController@dashboard` | `Admin\DashboardController@index` | `admin.dashboard` | `admin.dashboard` | Devina/Lydia |
| `@users` | `Admin\UserPageController@index` | `admin.users` | `admin.users` | Devina |
| `@catalog` | `Admin\CatalogPageController@index` | `admin.catalog` | `admin.catalog` | Lydia |
| `@reviewModeration` | `Admin\ReviewModerationPageController@index` | `admin.review-moderation` | `admin.review-moderation` | Lydia |
| `@monitoring` | `Admin\MonitoringPageController@index` | `admin.monitoring` | `admin.monitoring` | Lydia |
| `@payouts` | `Admin\PayoutPageController@index` | `admin.payouts` | `admin.payouts` | Lydia |
| `@communities` | `Admin\CommunityPageController@index` | `admin.communities` | `admin.communities` | unassigned/Lydia |
| `@discussionModeration` | `Admin\CommunityPageController@discussionModeration` | `admin.discussion-moderation` | `admin.discussion-moderation` | Lydia |
| `@login` | `Admin\AuthPageController@show` | `admin.login` | `admin.login` | Devina |

Shared page data (`admin`) lives in `Admin\Concerns\ProvidesAdminPageData`.

## 5. Community

`CommunityController` moved to `App\Http\Controllers\Community\CommunityController` with identical methods/behavior. Ownership is still unassigned; no community schema/business implementation was added.

## 6. Retired controllers

| File | Evidence before removal |
|---|---|
| `BuyerPagesController.php` | only `routes/web.php` referenced it; all 11 methods mapped above; `route:list` resolves after removal |
| `PublisherController.php` | only `routes/web.php`; 9 methods mapped; no test referenced the class |
| `AdminController.php` | only `routes/web.php`; 9 methods mapped; no test referenced the class |
| `AuthDemoController.php` | only `routes/web.php`; 6 methods mapped; no test referenced the class |

No controller was kept as a duplicate wrapper.
