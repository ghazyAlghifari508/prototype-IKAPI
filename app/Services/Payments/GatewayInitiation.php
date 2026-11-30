<?php

namespace App\Services\Payments;

use Carbon\CarbonImmutable;

/**
 * Result of a provider payment-session creation.
 *
 * The Snap token is a session token, not a gateway transaction id.
 */
final readonly class GatewayInitiation
{
    public function __construct(
        public string $merchantReference,
        public string $token,
        public string $redirectUrl,
        public ?string $gatewayTransactionId = null,
        public ?CarbonImmutable $expiresAt = null,
        public ?string $rawStatus = null,
    ) {}
}
