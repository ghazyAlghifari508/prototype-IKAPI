<?php

namespace Tests\Fakes;

use App\Contracts\Payments\PaymentGateway;
use App\Enums\PaymentStatus;
use App\Exceptions\Payments\PaymentGatewayException;
use App\Models\Order;
use App\Services\Payments\GatewayInitiation;
use App\Services\Payments\GatewayStatus;
use App\Services\Payments\VerifiedNotification;

/**
 * Deterministic C-10 double for tests and independent development.
 * It never performs network requests or changes business data.
 */
final class FakePaymentGateway implements PaymentGateway
{
    public ?GatewayInitiation $initiation = null;

    public ?GatewayStatus $status = null;

    public ?VerifiedNotification $notification = null;

    public ?PaymentGatewayException $initiationError = null;

    public ?PaymentGatewayException $statusError = null;

    public ?PaymentGatewayException $notificationError = null;

    public int $initiateCalls = 0;

    public int $statusCalls = 0;

    public int $notificationCalls = 0;

    public function initiate(Order $order, string $merchantReference, string $method): GatewayInitiation
    {
        $this->initiateCalls++;

        if ($this->initiationError instanceof PaymentGatewayException) {
            throw $this->initiationError;
        }

        return $this->initiation ??= new GatewayInitiation(
            merchantReference: $merchantReference,
            token: 'fake-snap-token',
            redirectUrl: 'https://app.sandbox.midtrans.com/fake',
        );
    }

    public function fetchStatus(string $merchantReference): GatewayStatus
    {
        $this->statusCalls++;

        if ($this->statusError instanceof PaymentGatewayException) {
            throw $this->statusError;
        }

        return $this->status ??= new GatewayStatus(
            merchantReference: $merchantReference,
            gatewayTransactionId: 'fake-transaction',
            rawStatus: 'pending',
            normalizedStatus: PaymentStatus::Pending,
            grossAmount: 10000,
        );
    }

    public function verifyNotification(array $payload): VerifiedNotification
    {
        $this->notificationCalls++;

        if ($this->notificationError instanceof PaymentGatewayException) {
            throw $this->notificationError;
        }

        return $this->notification ??= new VerifiedNotification(
            valid: true,
            orderId: (string) ($payload['order_id'] ?? 'fake'),
            statusCode: (string) ($payload['status_code'] ?? '200'),
            grossAmount: (string) ($payload['gross_amount'] ?? '10000.00'),
            transactionStatus: (string) ($payload['transaction_status'] ?? 'settlement'),
        );
    }
}
