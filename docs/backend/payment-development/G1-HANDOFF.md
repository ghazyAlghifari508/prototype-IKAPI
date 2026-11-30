# G1 Handoff — Checkout Contract & Cart Integration

## A. Implementation summary

Implemented a read-only checkout consumption boundary that, from an authenticated active buyer, resolves the buyer-owned cart, validates an optional selected subset against persisted cart items, applies C-04 purchasability, computes integer-IDR prices/discounts/subtotal from current database values, and returns a C-08-compatible result. No HTTP endpoint, order, payment, entitlement or cart mutation is included.

## B. Repository state

- Branch: `ghazy`.
- Starting commit: `5351f63cad39e0082fb7e783e3d4d4c51e6b3b5f` (foundation distributed).
- G1 files created:
  - `app/Services/Checkout/CheckoutCartQuery.php`
  - `tests/Feature/Checkout/CheckoutCartQueryTest.php`
  - `docs/backend/payment-development/01-checkout-cart-contract.md`
  - `docs/backend/payment-development/02-checkout-cart-validation.md`
  - `docs/backend/payment-development/G1-HANDOFF.md`
- Shared files modified: none.
- Uncommitted local prompt copy was preserved at `storage/app/p1-g1-prompt.md` (ignored) before switching branches.

## C. Checkout consumption API

```php
namespace App\Services\Checkout;

final class CheckoutCartQuery
{
    public const CURRENCY = 'IDR';

    /**
     * @param array<int, mixed>|null $selectedBookIds
     * @return array{cart_id:int|null, items:list<array<string,int|string>>, invalid_items:list<array{book_id:int,reason:string}>, subtotal:int, currency:string, can_checkout:bool}
     */
    public function preview(User $buyer, ?array $selectedBookIds = null): array;
}
```

- Authorization: `buyer` role + `active` status, then `CartPolicy@checkout` on the resolved cart.
- Query behavior: one cart lookup by `user_id`, eager-loaded book projection, single read transaction, no locks.
- Errors: `AuthorizationException` (403 semantics), `ValidationException` (422 semantics), database errors propagate unchanged.

## D. Contract compatibility

- C-04: status `published` + non-empty `file_path` metadata + positive price; no filesystem probe.
- C-08: exact field names, invalid reasons, `IDR`, `can_checkout` semantics.
- C-09: not implemented; G2 consumes the validated result and must revalidate transactionally.
- Canonical provider: Falih/D5 C-08 provider absent; this consumer reads shared Cart/CartItem/Book models.
- JavaScript: cart page is fixture-rendered; `data-id` values (`1`, `2`) are presentation identifiers, not persisted `book_id`s. Mapping is required from Falih/G2.
- Vayola/Dimas: no catalog provider service; price/status read from canonical DB columns.
- B8 seeds: `file_path = null` intentionally, so all seeded carts are non-purchasable per C-04.

## E. Price representation

| Field | Source | Example |
|---|---|---|
| unit_price | `books.price` | 100000 |
| discount_percent | `books.discount_percent` | 20 |
| effective_unit_price | `intdiv(price × (100−discount), 100)` | 80000 |
| quantity | `cart_items.quantity` | 1 |
| line_subtotal | effective × quantity | 80000 |
| subtotal | Σ valid line_subtotal | 80000 |

Rounding: no approved policy exists for fractional results. Current data divides exactly; implementation truncates via integer division and this decision is documented as pending. G2 must not double-subtract the discount when producing order-level subtotal/total.

## F. Business data safety

Automated test snapshots show zero change in `carts`, `cart_items`, `books`, `orders`, `order_items`, `payments`, `book_entitlements`, `publisher_earnings` across repeated previews, including explicit empty selection. No cart is created for buyers without one.

## G. Development scenarios

Usable with test-local factory books carrying `file_path`:
- Buyer A populated cart / Buyer B different cart / empty cart.
- Single, multi-item and multi-publisher carts.
- Discounted books, selected subsets.
- Draft/taken_down/archived and missing-metadata books for invalid-item behavior.
- B8 COM/LIB scenarios remain available for G2 data shape reference, but their books are not purchasable until file metadata is approved/seeded.

## H. Test results

| Check | Command | Result |
|---|---|---|
| Focused | `php artisan test tests/Feature/Checkout` | PASSED — 27 tests, 93 assertions |
| Full suite | `php artisan test` | PASSED — 347 tests, 1919 assertions |
| PHPStan | `vendor/bin/phpstan analyse` | PASSED — 0 errors |
| Pint | `vendor/bin/pint --test` | PASSED |

Unexecuted: HTTP endpoint tests (none exists), browser QA, Midtrans, per-PIC integration flows.

## I. G2 implementation prerequisites

- Call `CheckoutCartQuery::preview()` inside the order-creation transaction and revalidate.
- Create order/order items with snapshots (`book_title`, `book_slug`, `unit_price`, discount, quantity, line subtotal).
- Recompute order-level subtotal from original prices; apply approved fee/commission rules only when decided.
- Derive `reference`, expiry, payment attempts, idempotency.
- Consume selected cart items per C-09; do not create payment/entitlement before their phases.
- Add the HTTP endpoint and map exceptions to 401/403/409/422.

## J. Readiness decision

**READY FOR G2 WITH NON-BLOCKING LIMITATIONS.**

Reason: the checkout consumer works and is tested, but the canonical Falih C-08 provider is not implemented, the cart JS identifier mapping is pending, seeded books lack `file_path`, and fractional discount rounding needs an approved decision. None of these blocks starting G2 against the tested API; final cross-PIC integration must be re-verified when Falih/Vayola land.
