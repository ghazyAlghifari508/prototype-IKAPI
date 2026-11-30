# B9 / 01 — Transition Architecture

Phase B9 is shared integration infrastructure. It does not complete any PIC's feature.

## 1. Migration states

| State | Meaning | Evidence required |
|---|---|---|
| `DEMO_ONLY` | Prototype fixture/localStorage drives the screen; no backend authority | fixture consumer remains |
| `FOUNDATION_READY` | Schema/model/auth/authz/dev data exist; feature logic not implemented | B4–B8 evidence |
| `PARTIALLY_INTEGRATED` | Some shared data/identity comes from the server; remaining simulation boundaries documented | per-capability evidence |
| `BACKEND_INTEGRATED` | All implemented business operations use server state | feature tests + PIC implementation |
| `BLOCKED` | Missing requirement/schema/owner/contract | named blocker |

## 2. What B9 changed

| Capability | Before | After B9 | State |
|---|---|---|---|
| Routes | one `routes/web.php` (50+ product routes) | domain files under `routes/web/`, central require | `FOUNDATION_READY` |
| Page controllers | 4 multi-domain controllers + closures | domain controllers per B3 folder design | `FOUNDATION_READY` |
| Shared layouts | demo header/sidebar identity labels | real B6 identity, real POST logout, guest/member switch | `PARTIALLY_INTEGRATED` (identity only) |
| Cart page JS | one module owned by cart+checkout | cart / checkout / payment modules + explicit handoff | `PARTIALLY_INTEGRATED` (still simulated) |
| Forms/HTTP | no shared JS transport; inline validation only | shared `http.js`, `form-errors.js`, `notifications.js`, `session-context.js` | `FOUNDATION_READY` |
| Demo state | always-on browser simulation | server-controlled preview, hard-off in production | `DEMO_ONLY` for feature data, safely isolated |
| Catalog, cart, checkout, orders, library, reader, reviews, finance, content, community | fixture/localStorage | unchanged data source except shared identity | `DEMO_ONLY` / `FOUNDATION_READY` per feature |

## 3. Authoritative source per capability

| Capability | Authoritative source today | Target source | Owner |
|---|---|---|---|
| Identity / session | Laravel session (B6) | same | Fadli |
| Role/approval authorization | B7 middleware/policies | same | Fadli/Devina |
| Catalog data | `Fixtures` / JSON | `books`, `categories`, `publisher_profiles` | Vayola |
| Cart lines | DOM/fixture | `carts`, `cart_items` | Falih |
| Checkout/order | browser simulation | `orders`, `order_items`, `payments` | Ghazy |
| Library/reader | DOM/fixture + localStorage | `book_entitlements`, `reading_progress`, `bookmarks` | Devina/Falih |
| Reviews | fixture + localStorage | `reviews`, `review_replies` | Falih/Dimas |
| Publisher finance | in-memory fixture | `publisher_earnings`, `withdrawals` | Dimas/Lydia |
| Admin content/moderation | fixture + demo store | `events`, `news_articles`, `content_reports` | Lydia |
| Community | localStorage demo | blocked (no schema/owner) | unassigned |
| Agenda/news public | fixture | `events`, `news_articles` | Lydia/Aprila |

No screen has two authoritative business sources after B9: identity is server-side; everything still simulated is explicitly demo-preview-only and is not treated as backend truth.

## 4. Shared vs feature-specific

**Foundation-owned (B9):**

- `routes/web.php` registration + `routes/web/*` layout
- shared layouts (`resources/views/layouts/*`), public header, portal sidebar identity/logout
- `App\Support\Presentation\ViewerIdentity`, `App\Support\Frontend\DemoPreview`
- `components/ikapi/session-context`, `head` CSRF meta
- `resources/js/ikapi/shared/*`, `shell.js`, `modal.js`, `toast.js`
- auth/authz/session/models/enums (B4–B8, unchanged)

**PIC-owned:**

- every business query/mutation, validation rule, domain test, and feature-specific JS module
- feature views' data shape and server-side controller logic beyond mechanical extraction

## 5. Gradual migration lifecycle

```text
fixture/demo screen
      |
      v
foundation available (B4-B8)
      |
      v
domain entry point prepared (B9)
      |
      v
PIC implements operation
      |
      v
view reads authoritative server state
      |
      v
feature demo module retired (only after consumers verified)
      |
      v
feature + browser validation (later phase)
```

B9 stops at "domain entry point prepared". It does not mark any feature `BACKEND_INTEGRATED`.

## 6. Demo isolation rule

`App\Support\Frontend\DemoPreview::enabled()` is the only switch:

- default on for `local`/`testing`, off elsewhere;
- hard-off whenever `app()->isProduction()`;
- cannot be enabled by a browser parameter;
- gates the demo module group in `app.js`, the floating chatbot entry, and the payment simulation.

A demo preview is not authentication and grants no role, approval, entitlement, payment or financial capability.
