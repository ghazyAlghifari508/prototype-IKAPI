# B9 / 10 — Shared-File Conflict Mitigation

B9 reduces contention; it does not promise zero merge conflicts.

## 1. Before → after risk matrix

| Existing shared file | Current consumers | Risk before | B9 change | New primary owner | Remaining coordination |
|---|---|---|---|---|---|
| `routes/web.php` | all PICs | HIGH | central include + `routes/web/*` domain files | foundation (file list only) | add routes only in the domain file |
| `BuyerPagesController.php` | Fadli/Falih/Ghazy/Devina/Aprila | HIGH | split into 8 domain controllers, deleted | per domain | shared layouts only |
| `PublisherController.php` | Dimas/Devina | HIGH | split into 7 page controllers + alias controller, deleted | Dimas (invoice Devina) | `publisher` blade pages |
| `AdminController.php` | Devina/Lydia | HIGH | split into 8 controllers, deleted | Devina/Lydia | admin blade pages |
| `AuthDemoController.php` | Fadli | MEDIUM | split per auth page, deleted | Fadli | auth views |
| `CommunityController.php` | unassigned | LOW | moved to `Community\` namespace | unassigned | none |
| `resources/js/ikapi/p6/checkout/cart.js` | Falih + Ghazy | HIGH | split cart/checkout/payment, old file deleted | Falih / Ghazy | handoff contract |
| `buyer/checkout/cart.blade.php` | Falih + Ghazy | HIGH | composition + 3 partials | Falih (items), Ghazy (summary/payment) | composition changes |
| `layouts/public.blade.php` | all buyer pages | MEDIUM | session identity props | foundation | structural change needs coordination |
| `partials/public/header.blade.php` | all buyer pages | MEDIUM | real identity + logout | foundation | visual change needs coordination |
| `layouts/portal.blade.php` | publisher + admin | MEDIUM | real identity + logout | foundation | portal-specific props |
| `partials/portal/sidebar.blade.php` | publisher + admin | MEDIUM | real identity + logout | foundation | persona list |
| `Fixtures.php` / `resources/data/ikapi` | most PICs | MEDIUM | untouched | B8/B9 foundation; retire per feature | do not delete until consumers migrate |
| `Navigation.php` | all shells | LOW | untouched | foundation | menu changes coordinated |
| `components/ikapi/*` | forms/auth/portal | LOW | form-field error visibility + CSRF meta | foundation | component API is shared |
| `resources/js/app.js` | every page module | MEDIUM | demo group gated + shared imports | foundation | append module imports in its phase block |
| `shared.js` | buyer modules | LOW | untouched | foundation | only ≥2-consumer helpers |

## 2. Foundation-owned files (do not fork)

- `app/Models/*`, `app/Enums/*`, `app/Policies/*`, B6 auth classes, B7 middleware.
- `routes/web.php` registration order.
- `App\Support\Presentation\ViewerIdentity`, `App\Support\Frontend\DemoPreview`.
- `components/ikapi/session-context`, `head` CSRF meta.
- `resources/js/ikapi/shared/*`, `shell.js`, `modal.js`, `toast.js`.
- shared layouts/header/sidebar markup and identity props.

## 3. Domain-owned files

| Domain | Owner | Files |
|---|---|---|
| Catalog | Vayola | `Catalog\*`, `routes/web/catalog.php` |
| Account/auth | Fadli | `Auth\*PageController`, `Account\*`, `routes/web/auth.php`, `routes/web/account.php` |
| Cart | Falih | `Cart\*`, `ikapi/cart/*`, `partials/buyer/cart/items` |
| Checkout/payment | Ghazy | `Checkout\*` (future), `ikapi/checkout/*`, `partials/buyer/cart/summary`, `partials/buyer/checkout/payment-modal` |
| Orders | Ghazy/Aprila | `Orders\*`, `routes/web/orders.php` |
| Library/reader | Devina/Falih | `Library\*`, `Reader\*`, `routes/web/library.php`, `routes/web/reader.php` |
| Reviews | Falih | `Reviews\*`, `routes/web/reviews.php` |
| Publisher | Dimas | `Publisher\*` (except status/invoice owners noted), `routes/web/publisher.php` |
| Admin | Devina/Lydia | `Admin\*`, `routes/web/admin.php` |
| Content | Lydia/Aprila | `Content\*`, `routes/web/content.php` |
| Community | unassigned | `Community\*`, `routes/web/community.php` |

## 4. Rules for changing a shared component

1. Identify all consumers (grep + route/view tests).
2. Document the required change in the PR/feature note.
3. Preserve backward-compatible props where possible.
4. Coordinate with the foundation owner before changing markup classes/ids.
5. Do not create a permanent local duplicate.

## 5. B11 input

The owner matrix, controller map and JS module map in this folder are the source for future `AGENTS.md` / PIC instructions. B9 did not create agent instruction files.
