# B9 / 04 — Session-Aware Layouts

## 1. Identity source

`App\Support\Presentation\ViewerIdentity::current()` returns presentation-only fields from the real B6 guard:

```json
{ "authenticated": true, "role": "buyer|publisher|admin", "name": "...", "initials": "AH", "email": "...", "portal": "buyer" }
```

It never returns password/token/session id/financial/bank data and is not used for authorization. Server-side checks remain B7 middleware/policies.

## 2. Public header

`resources/views/partials/public/header.blade.php` + `layouts/public.blade.php`:

| Actor | Rendering |
|---|---|
| Guest | Masuk + Daftar + account pill (unchanged markup) |
| Authenticated buyer | member dropdown with real name/initials/email; real POST logout |
| Authenticated publisher/admin visiting public pages | same member dropdown (real identity); portal links remain governed by their own middleware |
| Proof page with explicit `account` section | explicit value wins (keeps P04/P05 showcase parity) |

Pages that previously forced `@section('account','guest')` (agenda, cart, community, chatbot) no longer do; the session decides. Auth-protected account pages keep `member` because their route already requires auth.

When the real identity is present, the legacy demo sync ids (`header-user-name`, `header-avatar`, `dropdown-user-email`, …) are **not emitted**, so a localStorage demo profile cannot overwrite the authenticated header.

## 3. Portal shells

`layouts/portal.blade.php`, `partials/portal/sidebar.blade.php`:

- publisher account block: real `publisher_profiles.publisher_name` + user email when authenticated, static "Akun Penerbit" fallback for proof pages.
- administrator account block: real user name + email when authenticated.
- icons, dimensions, truncation classes and markup structure unchanged.

## 4. Logout

All migrated logout controls use B6 `POST /keluar` with `@csrf`:

- buyer header dropdown (`Keluar Akun`) — POST form when authenticated;
- publisher/admin sidebar logout icon — POST form when authenticated.

Guests/proof pages keep the previous link fallback. Nothing logs out by deleting browser storage.

## 5. Client identity context

`resources/views/components/ikapi/session-context.blade.php` is included by public, portal, plain and auth layouts:

```html
<script type="application/json" id="ikapi-identity-context">{...}</script>
<script>window.IKAPI_RUNTIME = {"demoPreview":true,"routes":{"logout":"..."}};</script>
```

`resources/js/ikapi/shared/session-context.js` reads it defensively (missing/broken context ⇒ unauthenticated/demo off). It carries no authorization claim.

## 6. Remaining simulated layout behavior

| Item | Status | Owner |
|---|---|---|
| Cart count badge | page-provided fixture value on cart page; no global cart query | Falih |
| Profile avatar (image) | not persisted; initials fallback used | Fadli |
| Notification badge/panel | static prototype panel; no notification backend in schema | unassigned |
| Demo name/avatar sync on account pages | still exists in demo modules for preview; suppressed for real identity | Fadli/B9 |
| Publisher/admin account link target | admin account block still points at `admin.login` (no admin profile route) | Devina |
