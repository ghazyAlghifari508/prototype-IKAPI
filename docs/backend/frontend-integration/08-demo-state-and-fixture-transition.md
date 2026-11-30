# B9 / 08 — Demo State and Fixture Transition

## 1. What remains authoritative

| Domain | Authoritative source now | Demo dependency |
|---|---|---|
| Identity/role/approval | Laravel session + B7 | demo session keys are ignored for real access |
| Protected routes | B7 middleware/policies | none |
| Catalog content | `App\Support\Fixtures` / `resources/data/ikapi/*.json` | JSON fixtures |
| Cart/checkout/payment | browser DOM + fixtures | `p6/checkout` modules (now split) |
| Orders/history | `orders-p6.json` | fixture |
| Library/reader | DOM attributes + `reader.json` + localStorage | fixtures |
| Reviews | `reviews.json` + localStorage | fixtures |
| Publisher portal | `publisher.json` + in-memory JS arrays | demo state |
| Admin portal | `admin.json` + P07 demo store | demo state |
| Agenda/news | `agenda*.json` | fixtures |
| Community | `community-seed.json` + localStorage | demo state |
| Chatbot/FAQ | `faq.json` + hardcoded JS | demo |

## 2. Demo preview switch

`config/frontend-transition.php` + `App\Support\Frontend\DemoPreview`:

- default on for `local`/`testing`, off elsewhere;
- `FRONTEND_DEMO_PREVIEW` may override locally (empty = default);
- hard-off in production regardless of config;
- server-rendered as `window.IKAPI_RUNTIME.demoPreview`;
- gates `app.js` demo group and the floating chatbot entry;
- payment module additionally refuses the simulation when off.

No `?demo=1` browser switch exists. Demo state cannot grant a role, approval, entitlement, payment or balance.

## 3. localStorage keys

Full inventory and consumers: `docs/backend/audit/05-demo-state-inventory.md` (B1, unchanged). Status in B9:

| Key group | Keys | Status |
|---|---|---|
| Real identity demos | `ikapi_buyer_session_demo`, `ikapi_admin_session_demo`, `ikapi_publisher_session_demo` | demo only; never read for server authorization; real header identity suppresses demo sync ids |
| Profile/preferences | `ikapi_user_profile`, `ikapi_user_preferences`, `ikapi_reading_prefs_demo` | demo/preview only |
| Publisher application | `ikapi_publisher_application_demo`, preview key | demo only |
| Reviews/reports/reactions | `ikapi_rating_*`, `ikapi_user_review_history`, `ikapi_book_reports_demo`, `ikapi_comment_reports_demo`, `ikapi_comment_reactions_demo` | demo only |
| Reader | `ikapi_reader_settings`, `ikapi_reader_bookmarks`, `ikapi_reader_pos_*` | preferences/demo; presentation-only keys may stay |
| Community | `ikapi_communities_demo`, topics, replies, memberships, discussion reports | demo only; community blocked |
| Infrastructure | `ikapi_seed_*`, `ikapi_community_seed_version`, `ikapi_probe` | demo infrastructure |

No key was deleted in B9. No `localStorage.clear()` is used.

## 4. Mixed-state prevention

- Real authenticated header uses server identity; demo sync ids are omitted, so `syncGlobalIdentity()` cannot replace it.
- Real logout is POST `/keluar`, not a storage clear.
- Demo business state is loaded only under preview; a backend failure never switches preview on.
- No implicit import of demo records into orders/entitlements/finance.

## 5. Fixture retirement conditions

A fixture method/module may be removed only when:

1. no legitimate remaining consumer (grep + dynamic checks);
2. an equivalent backend source exists;
3. the owning PIC's feature is implemented and validated;
4. no demo-only preview depends on it;
5. regression checks pass.

`Fixtures.php` was not removed; no fixture/provider was retired in B9.

## 6. Retirement plan by domain

| Domain | Retire when |
|---|---|
| Catalog | Vayola renders `books`/`categories` from DB and parity passes |
| Cart | Falih's server cart replaces DOM items and handoff |
| Checkout/payment | Ghazy's server order/payment flow replaces simulation |
| Orders/invoice | Aprila/Devina read `orders/order_items/payments` |
| Library/reader | Devina/Falih read entitlements/progress/bookmarks and protected files |
| Reviews | Falih reads/writes `reviews`/`review_replies` |
| Publisher finance | Dimas/Lydia read earnings/withdrawals |
| Admin content/moderation | Lydia reads/writes content/reports/withdrawals |
| Agenda/news | Lydia/Aprila read `events`/`news_articles` |
| Community | only after schema/owner decision; currently blocked |

## 7. Production restrictions

- demo group not executed;
- chatbot widget not emitted;
- payment modal simulation not opened;
- header/portal identity from session;
- no fake success/fallback when a request fails.
