<?php

namespace App\Services\Payments;

use App\Contracts\Payments\EntitlementGranter;
use App\Contracts\Payments\PublisherEarningRecorder;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\Checkout\PaymentException;
use App\Exceptions\Payments\FulfillmentException;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\User;
use App\Support\Payments\PrototypePaymentMode;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Completes an isolated demo payment and its downstream business effects in one
 * transaction. It never accepts Midtrans evidence and never touches a payment
 * created by the actual provider flow (`provider != prototype`).
 */
final class CompletePrototypePayment
{
    public function __construct(
        private readonly EntitlementGranter $entitlements,
        private readonly PublisherEarningRecorder $earnings,
    ) {}

    /**
     * @return array{payment_id: int, order_id: int, payment_status: string, order_status: string, paid_at: string|null, payment_method: string, amount: int, entitlements_created: int, earnings_created: int, already_finalized: bool}
     *
     * @throws PaymentException
     */
    public function execute(User $buyer, int $paymentId): array
    {
        if (! PrototypePaymentMode::enabled()) {
            throw PaymentException::make('prototype_disabled', 404, 'Mode pembayaran simulasi tidak tersedia.');
        }

        try {
            return DB::transaction(function () use ($buyer, $paymentId): array {
                $payment = Payment::query()->whereKey($paymentId)->lockForUpdate()->first();

                if (! $payment instanceof Payment) {
                    throw PaymentException::notFound();
                }

                $order = Order::query()->whereKey($payment->order_id)->lockForUpdate()->first();

                if (! $order instanceof Order || (int) $order->buyer_user_id !== (int) $buyer->id) {
                    throw PaymentException::notFound();
                }

                if ((string) $payment->provider !== 'prototype') {
                    throw PaymentException::make('not_prototype_payment', 409, 'Pembayaran Midtrans aktual tidak dapat diselesaikan oleh simulator.');
                }

                if ($payment->status === PaymentStatus::Paid) {
                    if ($order->status !== OrderStatus::Paid) {
                        throw PaymentException::orderNotPayable('Pembayaran sudah diterima, menunggu penyelesaian pesanan.');
                    }

                    return $this->result($payment, $order, 0, 0, true);
                }

                if ($order->status !== OrderStatus::AwaitingPayment || $payment->status !== PaymentStatus::Pending) {
                    throw PaymentException::orderNotPayable('Pesanan ini tidak dapat dibayar.');
                }

                if ($order->payment_expires_at !== null
                    && CarbonImmutable::parse((string) $order->payment_expires_at)->isPast()) {
                    throw PaymentException::orderNotPayable('Batas waktu pembayaran pesanan ini telah berakhir.');
                }

                /** @var Collection<int, OrderItem> $items */
                $items = OrderItem::query()
                    ->where('order_id', $order->id)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                if ($items->isEmpty()) {
                    throw PaymentException::orderNotPayable('Pesanan tidak memiliki buku.');
                }

                $paidAt = CarbonImmutable::now();

                $payment->status = PaymentStatus::Paid;
                $payment->gateway_status = 'prototype_paid';
                $payment->paid_at = $payment->paid_at ?? $paidAt;
                $payment->last_verified_at = $paidAt;
                $payment->save();

                $order->status = OrderStatus::Paid;
                $order->paid_at = $order->paid_at ?? $paidAt;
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

                return $this->result($payment->refresh(), $order->refresh(), $entitlementsCreated, $earningsCreated, false);
            }, attempts: 3);
        } catch (FulfillmentException $exception) {
            throw PaymentException::make(
                'prototype_completion_failed',
                409,
                'Transaksi demo gagal diselesaikan dan seluruh perubahan dibatalkan.',
                ['reason' => $exception->errorCode],
            );
        }
    }

    /**
     * @return array{payment_id: int, order_id: int, payment_status: string, order_status: string, paid_at: string|null, payment_method: string, amount: int, entitlements_created: int, earnings_created: int, already_finalized: bool}
     */
    private function result(Payment $payment, Order $order, int $entitlementsCreated, int $earningsCreated, bool $alreadyFinalized): array
    {
        return [
            'payment_id' => (int) $payment->id,
            'order_id' => (int) $order->id,
            'payment_status' => $payment->status->value,
            'order_status' => $order->status->value,
            'paid_at' => $payment->paid_at === null ? null : CarbonImmutable::parse((string) $payment->paid_at)->toIso8601String(),
            'payment_method' => (string) $payment->method,
            'amount' => (int) $payment->amount,
            'entitlements_created' => $entitlementsCreated,
            'earnings_created' => $earningsCreated,
            'already_finalized' => $alreadyFinalized,
        ];
    }
}
