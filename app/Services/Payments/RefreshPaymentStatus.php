<?php

namespace App\Services\Payments;

use App\Contracts\Payments\PaymentGateway;
use App\Exceptions\Payments\FulfillmentException;
use App\Exceptions\Payments\PaymentGatewayException;
use App\Models\Payment;

/**
 * Explicit buyer/command-triggered provider status refresh (G5).
 *
 * Only payments created by the real provider-initiated flow (merchant reference
 * suffix -Pnn) are queried; synthetic seed records are never sent to Midtrans.
 */
final class RefreshPaymentStatus
{
    public function __construct(
        private readonly PaymentGateway $gateway,
        private readonly SynchronizePaymentStatus $synchronizer,
        private readonly FinalizeVerifiedPayment $finalizer,
    ) {}

    /**
     * @return array{outcome: string, deferred: bool, transitioned: bool, finalization?: array<string, mixed>}
     *
     * @throws PaymentGatewayException
     */
    public function refresh(Payment $payment): array
    {
        if ((string) $payment->provider !== 'midtrans' || preg_match('/-P\d{2}$/', (string) $payment->merchant_reference) !== 1) {
            throw PaymentGatewayException::invalidOrder('Payment was not created by the provider-initiated flow.');
        }

        $status = $this->gateway->fetchStatus((string) $payment->merchant_reference);
        $outcome = $this->synchronizer->sync($payment, $status);

        if ($outcome['outcome'] === 'deferred_success') {
            try {
                $finalization = $this->finalizer->execute($payment, $status);

                return [
                    'outcome' => 'finalized',
                    'deferred' => false,
                    'transitioned' => true,
                    'finalization' => $finalization,
                ];
            } catch (FulfillmentException) {
                return $outcome;
            }
        }

        return $outcome;
    }
}
