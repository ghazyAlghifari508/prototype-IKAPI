# G1 / 02 — Checkout Cart Validation Report

## Environment

- Branch: `ghazy` @ `5351f63` + G1 changes.
- PHP 8.4.27, Laravel 13.42.0, MySQL 8.4.3.
- Tests use the forced disposable database `ikapi_marketplace_test` from `phpunit.xml`.

## Commands and results

| Check | Command | Result |
|---|---|---|
| Focused tests | `php artisan test tests/Feature/Checkout` | **PASSED — 27 tests, 93 assertions** |
| Full regression | `php artisan test` | **PASSED — 347 tests, 1919 assertions** |
| Static analysis | `vendor/bin/phpstan analyse` | PASSED — 0 errors |
| Formatting | `vendor/bin/pint --test` | PASSED |
| Syntax | `php -l` on new files | PASSED |

## Positive scenarios

| ID | Scenario | Result |
|---|---|---|
| G1-T01 | Single valid item, discounted 20% | PASSED |
| G1-T02 | Multi-item database subtotal | PASSED |
| G1-T03 | Explicit selected subset | PASSED |
| G1-T04 | Selection omitted → whole cart | PASSED |
| G1-T05 | Discounted effective price (75,000 → 60,000) | PASSED |
| G1-T06 | Multi-publisher attribution | PASSED |
| G1-T07 | Current DB price after update | PASSED |
| G1-T08 | Repeated read-only query consistency | PASSED |

## Negative scenarios

| ID | Scenario | Result |
|---|---|---|
| G1-T09 | Buyer without cart → no cart created | PASSED |
| G1-T10 | Empty cart → non-checkoutable | PASSED |
| G1-T11 | Explicit empty selection stays empty | PASSED |
| G1-T12 | Malformed/zero/nested identifiers → validation error | PASSED |
| G1-T13 | Book outside cart → `not_in_cart` | PASSED |
| G1-T14 | Other buyer's cart item not exposed | PASSED |
| G1-T15 | Draft/taken_down/archived → `unavailable` | PASSED |
| G1-T15b | Published without full-book metadata → `unavailable` | PASSED |
| G1-T16 | Zero price → `price_missing` | PASSED |
| G1-T17 | Mixed valid+invalid → `can_checkout=false` | PASSED |
| G1-T18 | Duplicate identifiers → single subtotal | PASSED |
| G1-T19 | Inactive buyer → authorization denied | PASSED |
| G1-T20 | Publisher/admin → authorization denied | PASSED |

## Read-only verification

A test snapshots row counts for `carts`, `cart_items`, `books`, `orders`, `order_items`, `payments`, `book_entitlements`, `publisher_earnings` before and after repeated previews (whole cart and explicit empty selection) and asserts:

- all counts unchanged;
- cart item rows (including quantity and timestamps) unchanged.

## Known limitations

- Canonical C-08 provider (Falih) not implemented; checkout reads shared models directly.
- Cart page is still fixture-rendered; JS `data-id` is not a persisted `book_id`.
- Seeded books have `file_path = null`, so they are unavailable per C-04; tests use factory books with metadata.
- Fractional discount rounding is not defined by the contracts; implementation truncates and documents the pending decision.
- No HTTP endpoint exists in G1 (G2 owns `POST /keranjang/checkout`).
