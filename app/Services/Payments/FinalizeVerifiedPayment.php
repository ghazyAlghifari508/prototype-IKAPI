<?php

namespace App\Services\Payments;

use App\Contracts\Payments\EntitlementGranter;
use App\Contracts\Payments\PublisherEarningRecorder;
use App\Enums\EarningStatus;
use App\Enums\EntitlementStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\Payments\FulfillmentException;
use App\Models\BookEntitlement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PaymentNotification;
use App\Models\PublisherEarning;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * C-12 canonical atomic finalization (G6).
 *
 * The only operation that turns verified provider success into paid business
 * state plus one entitlement per purchased book and one earning per order item.
 * Order → payments → items locking matches G4/G5. No network calls here.
 */
final class FinalizeVerifiedPayment
{
    public function __construct(
        private readonly EntitlementGranter $entitlements,
        private readonly PublisherEarningRecorder $earnings,
    ) {}

    /**
     * @return array{payment_id: int, order_id: int, payment_status: string, order_status: string, paid_at: string|null, entitlements_created: int, earnings_created: int, already_finalized: bool}
     *
     * @throws FulfillmentException
     */
    public function execute(Payment $payment, GatewayStatus $status): array
    {
        $this->assertEvidence($payment, $status);

        return DB::transaction(function () use ($payment, $status): array {
            $order = Order::query()->whereKey($payment->order_id)->lockForUpdate()->first();
            $locked = Payment::query()->whereKey($payment->id)->lockForUpdate()->first();

            if (! $order instanceof Order || ! $locked instanceof Payment) {
                throw FulfillmentException::conflict('Local payment or order no longer exists.');
            }

            /** @var Collection<int, Payment> $orderPayments */
            $orderPayments = Payment::query()
                ->where('order_id', $order->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            /** @var Collection<int, OrderItem> $items */
            $items = OrderItem::query()
                ->where('order_id', $order->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $this->assertLockedState($locked, $order, $status, $items);

            $paidAt = $status->paidAt ?? CarbonImmutable::now();

            if ($locked->status === PaymentStatus::Paid) {
                if ($order->status !== OrderStatus::Paid) {
                    throw FulfillmentException::conflict('Payment is paid but the order is not.');
                }

                if (! $this->downstreamComplete($order, $items)) {
                    throw FulfillmentException::conflict('Paid order is missing required entitlement or earning records.');
                }

                return $this->result($locked, $order, 0, 0, true);
            }

            if ($order->status !== OrderStatus::AwaitingPayment) {
                throw FulfillmentException::conflict('Order is not awaiting payment.');
            }

            if ($locked->status !== PaymentStatus::Pending) {
                throw FulfillmentException::conflict('Late or conflicting verified success for a terminal payment attempt.');
            }

            $otherPaid = $orderPayments->contains(
                static fn (Payment $candidate): bool => (int) $candidate->id !== (int) $locked->id
                    && $candidate->status === PaymentStatus::Paid
            );

            if ($otherPaid) {
                throw FulfillmentException::conflict('Another payment attempt for this order is already paid.');
            }

            $locked->status = PaymentStatus::Paid;
            $locked->gateway_status = $status->rawStatus;
            $locked->paid_at = $paidAt;
            $locked->last_verified_at = CarbonImmutable::now();

            if ($locked->gateway_transaction_id === null && $status->gatewayTransactionId !== null) {
                $locked->gateway_transaction_id = $status->gatewayTransactionId;
            }

            $locked->save();

            $order->status = OrderStatus::Paid;
            $order->paid_at = $paidAt;
            $order->save();

            $entitlementsCreated = 0;
            $earningsCreated = 0;

            foreach ($items as $item) {
                $grant = $this->entitlements->grant((int) $order->buyer_user_id, (int) $item->book_id, (int) $item->id);

                if ($grant['created']) {
                    $entitlementsCreated++;
                }

                $fee = $item->platform_fee_amount === null ? 0 : (int) $item->platform_fee_amount;
                $earning = $this->earnings->record(
                    (int) $item->id,
                    (int) $item->publisher_profile_id,
                    (int) $item->subtotal,
                    $fee,
                );

                if ($earning['created']) {
                    $earningsCreated++;
                }
            }

            PaymentNotification::query()
                ->where('payment_id', $locked->id)
                ->whereNull('processing_result')
                ->update(['processing_result' => 'accepted', 'processed_at' => CarbonImmutable::now()]);

            return $this->result($locked, $order, $entitlementsCreated, $earningsCreated, false);
        }, attempts: 3);
    }

    private function assertEvidence(Payment $payment, GatewayStatus $status): void
    {
        if ((string) $payment->provider !== 'midtrans') {
            throw FulfillmentException::invalidEvidence('Payment provider is not Midtrans.');
        }

        if (! $this->isVerifiedSuccess($status)) {
            throw FulfillmentException::invalidEvidence('Provider status is not verified success evidence.');
        }

        if ($status->merchantReference !== (string) $payment->merchant_reference) {
            throw FulfillmentException::invalidEvidence('Verified reference does not match the local payment.');
        }

        if ($status->grossAmount !== (int) $payment->amount) {
            throw FulfillmentException::invalidEvidence('Verified amount does not match the local payment.');
        }
    }

    /**
     * @param  Collection<int, OrderItem>  $items
     */
    private function assertLockedState(Payment $payment, Order $order, GatewayStatus $status, $items): void
    {
        if ((int) $payment->amount !== $status->grossAmount || (int) $order->total !== $status->grossAmount) {
            throw FulfillmentException::invalidEvidence('Verified amount does not match payment and order totals.');
        }

        if (strtoupper((string) $payment->currency) !== 'IDR' || strtoupper((string) $order->currency) !== 'IDR') {
            throw FulfillmentException::invalidEvidence('Only IDR orders are supported.');
        }

        if ($payment->gateway_transaction_id !== null
            && $status->gatewayTransactionId !== null
            && (string) $payment->gateway_transaction_id !== $status->gatewayTransactionId) {
            throw FulfillmentException::invalidEvidence('Verified transaction id conflicts with the local payment.');
        }

        if ($items->isEmpty()) {
            throw FulfillmentException::conflict('Order has no purchasable items.');
        }
    }

    /**
     * @param  Collection<int, OrderItem>  $items
     */
    private function downstreamComplete(Order $order, $items): bool
    {
        foreach ($items as $item) {
            $hasEntitlement = BookEntitlement::query()
                ->where('user_id', $order->buyer_user_id)
                ->where('book_id', $item->book_id)
                ->where('status', EntitlementStatus::Active)
                ->exists();

            $hasEarning = PublisherEarning::query()
                ->where('order_item_id', $item->id)
                ->where('status', '!=', EarningStatus::Reversed)
                ->exists();

            if (! $hasEntitlement || ! $hasEarning) {
                return false;
            }
        }

        return true;
    }

    private function isVerifiedSuccess(GatewayStatus $status): bool
    {
        if ($status->rawStatus === 'settlement') {
            return $status->fraudStatus === null || $status->fraudStatus === 'accept';
        }

        return $status->rawStatus === 'capture' && $status->fraudStatus === 'accept';
    }

    /**
     * @return array{payment_id: int, order_id: int, payment_status: string, order_status: string, paid_at: string|null, entitlements_created: int, earnings_created: int, already_finalized: bool}
     */
    private function result(Payment $payment, Order $order, int $entitlementsCreated, int $earningsCreated, bool $alreadyFinalized): array
    {
        return [
            'payment_id' => (int) $payment->id,
            'order_id' => (int) $order->id,
            'payment_status' => $payment->status->value,
            'order_status' => $order->status->value,
            'paid_at' => $payment->paid_at === null ? null : CarbonImmutable::parse((string) $payment->paid_at)->toIso8601String(),
            'entitlements_created' => $entitlementsCreated,
            'earnings_created' => $earningsCreated,
            'already_finalized' => $alreadyFinalized,
        ];
    }
}
