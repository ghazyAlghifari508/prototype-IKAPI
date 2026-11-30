# B8 / 08 — Frontend Fixture Mapping for B9

B8 does not change `resources/views/`, `resources/css/`, `resources/js/` or `docs/design/prototype-copy/`. Existing fixtures and localStorage modules remain in place. This document maps what B9 can read from the seeded database.

## 1. Identity mapping strategy

The prototype uses string identifiers (`B01`, `IKP-20261115-081`, `USR-PMB-0042`, `community-filologi`); the database uses BIGINT keys plus business identifiers. Do **not** force database primary keys to match fixture IDs. Resolve by:

| Fixture identity | Database key |
|---|---|
| Book `B01` / slug | `books.slug` (`laskar-aksara-pasundan`) |
| Category label | `categories.slug` (`sastra-fiksi`) |
| Publisher display name | `publisher_profiles.slug` / `publisher_name` |
| Buyer profile `USR-PMB-0042` | `users.email = buyer.a@example.test` |
| Order `IKP-…` | `orders.reference` (`DEV-ORD-…`) — new canonical reference, not the demo ID |
| Review `rev-laskar-aksara` | `reviews` (user + book) |
| Agenda `ev-1` | `events.slug` |
| News `art-1` | `news_articles.slug` |

## 2. Fixture → database mapping

| Existing fixture/module | Existing identifier | Related feature | Target database entity | Seed scenario | B9/PIC responsibility |
|---|---|---|---|---|---|
| `resources/data/ikapi/books.json` (12 local titles) | slugs `laskar-aksara-pasundan` … `kumpulan-cerpen-pasundan-kiwari` | catalog, home shelves, detail, preview | `books` + `book_categories` | BOOK-01..BOOK-12 | Vayola switches catalog/detail reads; keep same titles, prices, covers |
| `catalog.json` facets | 4 category labels | filter/search/sort | `categories`, `books`, `publisher_profiles` | CAT-01..04 | Vayola; page size 12 and price range 20.000–100.000 still fit |
| `resources/data/ikapi/profile.json` | `fullName: Ahmad Hidayat` | account profile sidebar | `users` + `buyer_profiles` (`buyer.a@example.test`) | BUYER-A | Fadli/Devina; use session user, not `ikapi_user_profile` |
| `orders.json`, `orders-p6.json` | `IKP-20261115-081`, `IKP-20261112-042`, … | purchase history, invoice | `orders`, `order_items`, `payments` | COM-01..COM-10 | Aprila/Devina/Ghazy; use `DEV-ORD-…` references |
| Publisher `BASE_ORDERS` in `p8/*.js` | `ORD-2026-11082` | publisher incoming orders | `orders`/`order_items` filtered by `publisher_profile_id` | COM-02/07/08/09/10 | Dimas |
| `p8/finance.js` BASE/state | balance/withdrawal rows | publisher finance | `publisher_earnings`, `withdrawals`, `withdrawal_status_histories` | FIN, WDR | Dimas/Lydia; remove 10% fee hardcode from the fixture, use DB values |
| `p8/invoice.js` fee rate | `10%` | invoice | derived from `orders`/`order_items` | COM-02, COM-07 | Ghazy/Devina; D-12 still unapproved — do not re-hardcode a fee |
| `publisher.json` FILLED/EMPTY | revenue/balance strings | publisher dashboard | aggregate of `publisher_earnings` | FIN-01..04 | Dimas |
| `resources/data/ikapi/users.json` | `REG-2026-…`, `publisher.pending` | admin account/verification queue | `users`, `publisher_profiles`, `publisher_verifications` | PUB-05, PUB-06 | Devina/Fadli |
| `admin.json` queue | pending publishers/reports/withdrawals | admin dashboard | `publisher_profiles`, `content_reports`, `withdrawals` | MOD, WDR | Devina/Lydia |
| `reviews.json` | `rev-laskar-aksara`, `rev-pendidikan-sunda` | book detail/review list | `reviews`, `review_replies` | REV-01..REV-05 | Falih/Vayola |
| `agenda.json`, `agenda-detail.json` | `ev-1`..`ev-3`, `art-1`.. | agenda/news | `events`, `news_articles` | AGD-01..05, NEWS-01..04 | Lydia/Aprila |
| `reader.json`, `preview.json` | page/chapter content | web reader/preview | **not in database**; only `reading_progress.position` / `bookmarks.position` are persisted | LIB-04..06 | Falih; protected delivery out of scope |
| `resources/data/ikapi/communities.json`, `community-seed.json` | `community-*` | community directory/topics | **no table** (B2 D-29) | — | Lydia only after schema approval |
| `resources/data/ikapi/faq.json` | help entries | help/chatbot | no table (static page) | — | not migrated in B8 |
| localStorage `ikapi_buyer_session_demo` | demo identity | all buyer pages | `Auth::user()` | BUYER-A/B | Fadli/B9 replace identity source |
| localStorage `ikapi_user_profile` | profile object | 6 modules | `users`/`buyer_profiles` | BUYER-A | Fadli/B9 |
| localStorage `ikapi_rating_*`, `ikapi_user_review_history` | review objects | detail/reviews | `reviews`, `review_replies` | REV-01..05 | Falih |
| localStorage `ikapi_reader_bookmarks` | bookmark array | reader | `bookmarks` | LIB-06 | Falih |
| localStorage `ikapi_reader_pos_laskar_aksara` | page index string | reader | `reading_progress.position` | LIB-04/05 | Falih |
| localStorage `ikapi_book_reports_demo`, `ikapi_comment_reports_demo` | report arrays | moderation | `content_reports` | MOD-01/02 | Lydia/Falih |
| localStorage `ikapi_communities_demo` etc. | community arrays | community + admin | **no table** | — | blocked |
| `ikapi_publisher_application_demo` | application object | publisher status | `publisher_profiles` + `publisher_verifications` | PUB-05/06 | Fadli/Devina |

## 3. Visual data compatibility

The seeded published catalog reuses the prototype titles, authors, publisher display names, 4 category labels, integer prices (38.000–74.000), page counts and existing cover files (`public/assets/ikapi/covers/`). Descriptions are a similar length to the prototype synopsis so cards/details do not collapse or overflow. The 12-books-per-page catalog size is preserved.

`preview_path` and `file_path` are `null`, so B9 must not render a download/preview link from the database until the PIC implements protected delivery and real sample files. The existing preview/reader pages continue to use fixtures.

## 4. Empty-state coverage

| Empty state | Account/scenario |
|---|---|
| Empty cart | `buyer.empty@example.test` |
| Empty library | `buyer.empty@example.test` |
| Empty purchase history | `buyer.empty@example.test` |
| No bookmarks | all buyers except A and B |
| No reviews | 11 of 16 books |
| Publisher without products | pending/rejected publishers |
| Publisher without sales | Geger Sunten (Publisher D) |
| No withdrawal history | Geger Sunten |
| Empty community | no data (schema deferred) |

## 5. Data-source boundary

- Migrated pages must read the database; unmigrated pages may keep demo state.
- Never treat fixtures and database as authoritative at the same time for one screen.
- Do not delete fixtures/localStorage in B8. Removal belongs to B9 and the owning PIC after the replacement passes QA.
- `resources/views/`, `resources/css/`, `resources/js/` and `docs/design/prototype-copy/` are untouched by B8.
