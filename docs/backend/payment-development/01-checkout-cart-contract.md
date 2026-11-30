# G1 / 01 — Checkout Cart Contract Reference

## Implementation

| Item | Actual |
|---|---|
| Class | `App\Services\Checkout\CheckoutCartQuery` |
| File | `app/Services/Checkout/CheckoutCartQuery.php` |
| Method | `preview(User $buyer, ?array $selectedBookIds = null): array` |
| Contract | C-08 PurchasableCartQuery (consumer side) |
| Provider status | Canonical C-08 provider (Falih/D5) not implemented yet; this is a checkout-owned read-only consumer of the shared Cart/CartItem/Book records |
| Read-only | Yes; no writes, no cart creation, no locks, single read transaction |

## Input

- `$buyer`: authenticated `App\Models\User` from the server-side session; must be `role=buyer` and `status=active`.
- `$selectedBookIds`:
  - `null` (omitted): whole buyer-owned cart.
  - `[]` (explicit empty): no items, not checkoutable.
  - list of positive integers: selected subset of the buyer-owned cart; duplicates are collapsed.
  - malformed values (strings, zero, nested arrays): `Illuminate\Validation\ValidationException`.

## Output (C-08)

```php
[
    'cart_id' => int|null,
    'items' => [[
        'book_id', 'publisher_profile_id', 'book_title', 'book_slug',
        'unit_price', 'discount_percent', 'effective_unit_price',
        'quantity', 'line_subtotal',
    ]],
    'invalid_items' => [['book_id' => int, 'reason' => 'unavailable|price_missing|not_in_cart']],
    'subtotal' => int,
    'currency' => 'IDR',
    'can_checkout' => bool,
]
```

- `can_checkout` is true only with ≥1 valid item and no selected invalid item.
- No `file_path`, publisher bank data or private buyer attributes are exposed.
- `cart_id` is null when the buyer has no cart; no cart is created.

## Authorization and ownership

- Non-buyer, inactive/suspended buyer → `AuthorizationException`.
- Cart is resolved by `carts.user_id = authenticated buyer id`; the browser cannot supply a cart id.
- `Gate::forUser($buyer)->authorize('checkout', $cart)` (existing `CartPolicy`) is enforced after lookup.
- Selected identifiers outside the buyer cart → `not_in_cart`; no titles or data from other buyers are returned.

## Purchasability (C-04)

A cart item is valid only when:

1. `books.status = published`;
2. `books.file_path` is present (non-empty metadata); no filesystem check is performed, so seeded paths without real files are not rejected for that reason;
3. `books.price > 0`;
4. `discount_percent` is within the schema range;
5. persisted `cart_items.quantity >= 1`.

Invalid reasons map to the approved C-08 codes only (`unavailable`, `price_missing`, `not_in_cart`). Quantity `< 1` is defensive and maps to `unavailable` because C-08 has no dedicated code.

## Pricing semantics

- `unit_price` = `books.price` (integer IDR, current DB value).
- `discount_percent` = `books.discount_percent`.
- `effective_unit_price` = `intdiv(price × (100 − discount), 100)`.
- `line_subtotal` = `effective_unit_price × cart_items.quantity`.
- `subtotal` = sum of valid `line_subtotal`.
- Browser-supplied prices/totals are impossible through this method and are never read from request data.

**Known ambiguity:** the approved contracts do not define rounding for fractional IDR results. Current canonical data (prices in multiples of 1000, integer discounts) divides exactly; for hypothetical fractional values the implementation truncates via integer division. This needs an explicit decision before G2 persists order totals if non-divisible prices are allowed.

## G2 consumption

G2 should call `preview()` inside its order-creation transaction (revalidation), then:

- use `unit_price`/`discount_percent` for snapshots;
- compute order-level `subtotal` from original prices only once (do not subtract the discount twice);
- use `effective_unit_price × quantity` for charged line subtotal;
- persist order/item snapshots, then clear/consume cart items per C-09.

## Dependencies and gaps

- Falih: canonical selected book identifiers and C-08 provider; current cart JS sends fixture `data-id` values, not persisted `book_id`s.
- Vayola/Dimas: canonical purchasability + price already represented by the shared schema; no provider service exists yet.
- B8 seeds: all books intentionally have `file_path = null`, so seeded carts are non-purchasable per C-04. Tests use factories with file metadata; full seeded checkout needs an approved data decision.
