<?php

namespace App\Services\Payments;

use App\Enums\PaymentStatus;
use App\Exceptions\Payments\PaymentGatewayException;
use App\Models\Order;
use App\Models\Payment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Canonical verified payment status transition logic (G5).
 *
 * Never marks a payment or order paid: verified success remains deferred
 * evidence for G6. Locks the order first (G4 order-level protocol), then the
 * payment, and revalidates identities/amounts before any transition.
 */
final class SynchronizePaymentStatus
{
    /**
     * @return array{outcome: string, deferred: bool, transitioned: bool}
     *
     * @throws PaymentGatewayException
     */
    public function sync(Payment $payment, GatewayStatus $status): array
    {
        return DB::transaction(function () use ($payment, $status): array {
            $order = Order::query()
                ->whereKey($payment->order_id)
                ->lockForUpdate()
                ->first();

            $lockedPayment = Payment::query()
                ->whereKey($payment->id)
                ->lockForUpdate()
                ->first();

            if (! $order instanceof Order || ! $lockedPayment instanceof Payment) {
                throw PaymentGatewayException::invalidResponse('Local payment or order no longer exists.');
            }

            if ((string) $lockedPayment->merchant_reference !== $status->merchantReference) {
                throw PaymentGatewayException::invalidResponse('Verified status reference does not match the local payment.');
            }

            if ((int) $lockedPayment->amount !== $status->grossAmount || (int) $order->total !== $status->grossAmount) {
                throw PaymentGatewayException::invalidResponse('Verified amount does not match the local payment/order.');
            }

            if ($lockedPayment->gateway_transaction_id !== null
                && $status->gatewayTransactionId !== null
                && (string) $lockedPayment->gateway_transaction_id !== $status->gatewayTransactionId) {
                throw PaymentGatewayException::invalidResponse('Verified transaction id conflicts with the local payment.');
            }

            $lockedPayment->last_verified_at = CarbonImmutable::now();

            if ($status->gatewayTransactionId !== null && $lockedPayment->gateway_transaction_id === null) {
                $lockedPayment->gateway_transaction_id = $status->gatewayTransactionId;
            }

            if ($status->expiresAt !== null) {
                $lockedPayment->expires_at = $status->expiresAt;
            }

            $lockedPayment->gateway_status = $status->rawStatus;

            if ($lockedPayment->status === PaymentStatus::Paid) {
                $lockedPayment->save();

                return ['outcome' => 'paid_protected', 'deferred' => false, 'transitioned' => false];
            }

            $verifiedSuccess = $this->isVerifiedSuccess($status);

            if ($verifiedSuccess) {
                $lockedPayment->save();

                return [
                    'outcome' => $lockedPayment->status === PaymentStatus::Pending ? 'deferred_success' : 'late_success_conflict',
                    'deferred' => true,
                    'transitioned' => false,
                ];
            }

            if ($lockedPayment->status !== PaymentStatus::Pending) {
                $lockedPayment->save();

                return ['outcome' => 'terminal_preserved', 'deferred' => false, 'transitioned' => false];
            }

            if ($status->normalizedStatus === PaymentStatus::Pending) {
                $lockedPayment->save();

                return ['outcome' => 'pending', 'deferred' => false, 'transitioned' => false];
            }

            $target = match ($status->normalizedStatus) {
                PaymentStatus::Failed => PaymentStatus::Failed,
                PaymentStatus::Cancelled => PaymentStatus::Cancelled,
                PaymentStatus::Expired => PaymentStatus::Expired,
                default => null,
            };

            if ($target === null) {
                $lockedPayment->save();

                return ['outcome' => 'ignored', 'deferred' => false, 'transitioned' => false];
            }

            $lockedPayment->status = $target;
            $lockedPayment->save();

            return ['outcome' => $target->value, 'deferred' => false, 'transitioned' => true];
        }, attempts: 3);
    }

    public function isVerifiedSuccess(GatewayStatus $status): bool
    {
        if ($status->rawStatus === 'settlement') {
            return $status->fraudStatus === null || $status->fraudStatus === 'accept';
        }

        return $status->rawStatus === 'capture' && $status->fraudStatus === 'accept';
    }
}
