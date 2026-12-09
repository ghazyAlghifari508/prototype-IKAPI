# G6 Handoff — Atomic Payment Finalization, Entitlement & Publisher Earnings

## A. Implementation summary

G6 adds the canonical C-12 atomic finalization: one transaction marks payment and order paid, grants one entitlement per purchased book, records one publisher earning per order item, and completes deferred notifications. G5's verified webhook, buyer refresh and reconciliation now run through it.

| Item | Actual |
|---|---|
| Branch | `ghazy` |
| Starting commit | `1980332e3fbbcf5af9f8a2474eb53ba05f4791ca` (G4) + uncommitted G5 work |
| Created | `app/Contracts/Payments/{EntitlementGranter,PublisherEarningRecorder}.php`, `app/Exceptions/Payments/FulfillmentException.php`, `app/Services/Entitlements/GrantBookEntitlement.php`, `app/Services/Finance/RecordPublisherEarning.php`, `app/Services/Payments/FinalizeVerifiedPayment.php`, `tests/Feature/Payments/{PaymentFinalizationTest,PaymentFinalizationIntegrationTest}.php`, this handoff |
| Modified | `ProcessPaymentNotification`, `RefreshPaymentStatus` (finalize deferred success), `PaymentServiceProvider` (provider bindings), `resources/js/ikapi/checkout/payment.js` (paid success panel) |

## B. Canonical finalization contract

```php
namespace App\Services\Payments;

final class FinalizeVerifiedPayment
{
    /**
     * @return array{payment_id:int, order_id:int, payment_status:string, order_status:string, paid_at:?string,
     *               entitlements_created:int, earnings_created:int, already_finalized:bool}
     * @throws \App\Exceptions\Payments\FulfillmentException
     */
    public function execute(\App\Models\Payment $payment, GatewayStatus $status): array;
}
```

Preconditions: provider `midtrans`, verified success (`settlement` with fraud null/accept, or `capture`+accept), reference/amount already matched. Only trusted server-side paths call it: verified webhook, buyer refresh, reconciliation command. No public mark-paid endpoint exists.

## C. Transaction integrity

- One `DB::transaction(attempts: 3)`; lock order: **order → payments (order scope) → order items** (aligned with G4/G5 order-first protocol).
- Revalidates locked reference, amount equality (`payment.amount = order.total = verified gross`), IDR currency, transaction-id consistency, non-empty items.
- Payment: `pending → paid`, `paid_at` from provider timestamp or now, `gateway_status` = raw verified status, transaction id adopted when local null, `last_verified_at` refreshed.
- Order: `awaiting_payment → paid`, `paid_at` same canonical timestamp. Historical monetary snapshots untouched.
- Notifications with `payment_id` and null result become `accepted` + `processed_at` inside the same transaction.
- Any provider failure or conflict throws; entire transaction rolls back (proved by tests).
- No network in the transaction.

## D. C-13 integration (approved minimal shared write)

- Interface `App\Contracts\Payments\EntitlementGranter`; implementation `App\Services\Entitlements\GrantBookEntitlement` (library domain, minimal).
- Inputs from persisted purchase: `buyer_user_id`, `order_items.book_id`, `order_items.id`.
- Creates `book_entitlements` active with `granted_at`; unique `(user_id, book_id)` respects existing rows.
- Existing active entitlement → preserved, `created=false`, original `order_item_id`/`granted_at` untouched.
- Revoked entitlement → `fulfillment_conflict` and full rollback (no silent reactivation).
- Duplicate-key race re-reads the row instead of failing.

## E. C-17 integration (approved minimal shared write)

- Interface `App\Contracts\Payments\PublisherEarningRecorder`; implementation `App\Services\Finance\RecordPublisherEarning` (finance domain, minimal).
- `gross_amount = order_items.subtotal` (post item-level discount, no double deduction); attribution from `order_items.publisher_profile_id`.
- `platform_fee_amount = order_items.platform_fee_amount ?? 0`; `net_amount = gross − fee`; fee must be 0..gross.
- New rows: `status = pending`, `available_at = null`, `withdrawal_id` untouched (no invented availability schedule).
- Existing earning must match publisher/gross/fee/net or the finalization conflicts; no duplicate rows, no withdrawn/reserved reset.

## F. Idempotency

- Already finalized (payment paid + order paid + downstream records present) → `already_finalized=true`, zero new effects.
- Paid order with missing entitlement/earning → integrity conflict, no mutation.
- Paid payment with unpaid order → conflict (no false completion, no automatic repair).
- Late settlement on terminal attempt → `fulfillment_conflict`, status preserved.
- Another already-paid attempt for the order → conflict; no second fulfillment.
- Different notifications for the same payment reuse the same payment row and cannot create duplicate effects.
- Concurrency: sequential coverage only; parallel finalization NOT EXECUTED.

## G. Webhook and reconciliation

- `ProcessPaymentNotification`: on `deferred_success`, notification is recorded as deferred and the finalizer runs inside the same transaction; success → notification `accepted` and HTTP **200 `finalized`**; finalizer conflict/dependency failure keeps deferred evidence and returns **503 awaiting_finalization**.
- `RefreshPaymentStatus` (buyer refresh + `payments:reconcile`): finalizes deferred success; failures keep the pending/deferred state.
- No-webhook success is finalized only through Status API evidence; no fake `signature_verified` rows are created.
- Scheduler: not implemented; reconciliation is manual/buyer-triggered (documented).

## H. Frontend integration

`checkPaymentStatus()` treats the server response as authoritative: success panel shows only when `payment_status=paid` **and** `order_status=paid`, with the real order reference/amount; verified-but-unfinalized keeps the “menunggu penyelesaian pesanan” state. Snap callbacks still never mark success. Library/invoice/purchase-history links remain other PICs' work.

## I. Test evidence

| Check | Command | Result |
|---|---|---|
| Finalization | `php artisan test tests/Feature/Payments/PaymentFinalizationTest.php` | PASSED — 20 tests, 90 assertions |
| Integration (webhook/refresh/command) | `…/PaymentFinalizationIntegrationTest.php` | PASSED — 5 tests, 36 assertions |
| Payments suite | `php artisan test tests/Feature/Payments` | PASSED — 107 tests, 387 assertions |
| Full suite | `php artisan test` | **PASSED — 481 tests, 2439 assertions** |
| PHPStan | `vendor/bin/phpstan analyse` | PASSED — 0 errors |
| Pint | `vendor/bin/pint --test` | PASSED |
| Vite build | `node node_modules/vite/bin/vite.js build` | PASSED |
| Concurrency | parallel finalization | NOT EXECUTED |

Rollback is proven by injecting failing providers: earning failure rolls back payment/order/entitlements; entitlement failure rolls back everything.

## J. Remaining decisions

D-12 platform commission (temporary 0/snapshot), D-18 availability (temporary pending/null), late-settlement policy, refund/revocation/chargeback, duplicate successful attempt policy, public webhook delivery, G2/G4/G5 parallel concurrency, Falih cart UI.

## K. G7 requirements

- Consume `orders.status=paid`, `orders.paid_at`, entitlements and earnings for status/expiry/retry display.
- Keep one paid-finalization authority (`FinalizeVerifiedPayment`); no second paid path.
- Reconcile deferred/terminal conflicts with real provider evidence; do not downgrade paid states.
- Run end-to-end Sandbox verification once a public webhook URL and a completed simulator payment exist.
- Final regression: G1–G6 suites, PHPStan, Pint, Vite build.

## L. Readiness

**READY FOR G7 WITH NON-BLOCKING LIMITATIONS.**

Source, atomic transaction, rollback, idempotency and integration paths are implemented and tested. Actual Sandbox fulfillment was NOT executed (no completed Sandbox payment/public webhook available); C-13/C-17 implementations are the approved minimal canonical writes and still need review by Devina/Dimas owners. No payment was marked paid without the full atomic set of effects.
