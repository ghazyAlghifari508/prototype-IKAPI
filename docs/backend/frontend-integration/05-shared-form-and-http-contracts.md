# B9 / 05 — Shared Form and HTTP Contracts

## 1. Blade forms (default)

Use native HTML forms for normal operations; do not turn everything into AJAX.

```blade
<form method="POST" action="{{ route('actual-route-name') }}">
    @csrf
    {{-- PUT/PATCH/DELETE: @method('PUT') --}}

    <x-ikapi.form-field
        name="email"
        label="Alamat Email"
        type="email"
        :value="old('email')"
        :error="$errors->first('email')"
        required />

    <button type="submit">Simpan</button>
</form>
```

Conventions:

| Concern | Convention |
|---|---|
| HTTP method | POST for create/action; `@method` for PUT/PATCH/DELETE once a route exists |
| CSRF | `@csrf` on every state-changing form; `<meta name="csrf-token">` for fetch |
| Input names | `snake_case`, must match server validation keys |
| Old input | `old('field')` only for non-sensitive fields; **never** repopulate password/token fields |
| Validation errors | pass `:error="$errors->first('field')"` to `x-ikapi.form-field`; the error line is hidden when empty and gets `aria-invalid` when shown |
| Success | redirect + `session('status')`; do not fake success on the client |
| Failure | redirect back with `$errors`, or JSON error for AJAX |
| Loading | `setSubmitting(form, true)` from `shared/form-errors.js` |

Existing component: `resources/views/components/ikapi/form-field.blade.php` (tones `neutral`/`portal`, icon, required, error line). No second component library was added.

## 2. Shared HTTP utility

`resources/js/ikapi/shared/http.js`:

```js
import { requestJson, HttpError } from './shared/http.js';

try {
    const payload = await requestJson('/keranjang/item', {
        method: 'POST',
        body: { book_id: 12 },
    });
    // payload is authoritative success data
} catch (error) {
    if (error instanceof HttpError) {
        // error.status, error.code, error.errors
    }
}
```

Behavior:

- same-origin fetch with `credentials: 'same-origin'`;
- CSRF token from `meta[name="csrf-token"]` sent as `X-CSRF-TOKEN` for non-GET/HEAD;
- JSON body automatically encoded unless `FormData`;
- JSON parsed only when `content-type` includes `json`; non-JSON success ⇒ `HttpError('invalid_response')`;
- non-2xx ⇒ `HttpError` with normalized `code`:
  `401 unauthenticated`, `403 forbidden`, `404 not_found`, `409 conflict`, `419 session_expired`, `422 validation_failed`, `429 too_many_requests`, `5xx server_error`;
- network failure ⇒ `network_error`;
- **no automatic retry** for mutations (checkout/payment/withdrawal financial safety).

The utility contains no cart/payment/entitlement/withdrawal business rules.

## 3. Validation error helpers

`resources/js/ikapi/shared/form-errors.js`:

- `applyFormErrors(form, errors)` writes into existing `[data-ikapi-error-for="field"]` elements; returns count rendered; never creates new UI.
- `clearFormErrors(form)` empties/hides those elements.
- `setSubmitting(form, bool)` disables submit controls + `aria-busy`, restores on failure.

A PIC places an error element with its existing visual classes next to the field and adds the data attribute.

## 4. Notifications and loading

`resources/js/ikapi/shared/notifications.js` reuses the renderers already in the repo:

1. `window.IkapiToast` (portal `<x-ikapi.toast>`),
2. `window.IkapiBuyerToast` (buyer bottom-right toast),
3. `window.IkapiNotice` (demo notice renderer).

`notifySuccess` must be called only after a real success response. A failed request shows an error; it never shows a success message.

Loading states use the existing submit buttons/spinners; no global full-page loader was added.

## 5. Empty state vs failure state

| Situation | UI rule |
|---|---|
| Request succeeded, zero rows | existing empty state (e.g. empty cart/library) |
| Request failed | error state/message; **not** empty state |
| Financial query failed | error; never “Rp 0” as a fallback |
| Identity unavailable | guest rendering, never a fake authenticated user |

## 6. Route URL sharing

- Blade uses `route('name')` for form actions and links.
- JS receives only page-specific endpoints through server-rendered data attributes:

```blade
<button data-endpoint="{{ route('actual-existing-route-name') }}">
```

- No global route catalog is exported. No JavaScript route is invented before its route exists.
- Resource identifiers use approved identifiers (`book:slug`, order reference, withdrawal id), not prototype numeric ids.

## 7. JavaScript tests

No JS test runner exists and B9 did not install one. The import graph and the documented cart↔checkout handoff are checked statically in `tests/Feature/Transition/JavaScriptSeparationTest.php`; `vite build` verifies module syntax/bundling. Browser-level behavior remains a later-phase check.
