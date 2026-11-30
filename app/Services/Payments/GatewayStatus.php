<?php

namespace App\Services\Payments;

use App\Enums\PaymentStatus;
use Carbon\CarbonImmutable;

/**
 * Provider status evidence. normalizedStatus is a gateway-level interpretation
 * only; it is not a payment finalization decision.
 */
final readonly class GatewayStatus
{
    public function __construct(
        public string $merchantReference,
        public ?string $gatewayTransactionId,
        public string $rawStatus,
        public ?PaymentStatus $normalizedStatus,
        public int $grossAmount,
        public ?string $fraudStatus = null,
        public ?string $statusCode = null,
        public ?string $paymentType = null,
        public ?CarbonImmutable $paidAt = null,
        public ?CarbonImmutable $expiresAt = null,
    ) {}
}
