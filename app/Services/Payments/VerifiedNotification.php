<?php

namespace App\Services\Payments;

/**
 * Structured signature-verification result for G5. No persistence or business
 * effect is performed here.
 */
final readonly class VerifiedNotification
{
    public function __construct(
        public bool $valid,
        public string $orderId,
        public string $statusCode,
        public string $grossAmount,
        public string $transactionStatus,
        public ?string $fraudStatus = null,
        public ?string $paymentType = null,
    ) {}
}
