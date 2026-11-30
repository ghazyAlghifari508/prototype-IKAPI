<?php

namespace App\Contracts\Payments;

use App\Exceptions\Payments\PaymentGatewayException;
use App\Models\Order;
use App\Services\Payments\GatewayInitiation;
use App\Services\Payments\GatewayStatus;
use App\Services\Payments\VerifiedNotification;

/**
 * C-10 payment provider boundary (G3).
 *
 * The gateway only produces provider evidence. It never creates payment
 * attempts, changes order/payment state, or finalizes fulfillment.
 */
interface PaymentGateway
{
    /**
     * Create a provider payment session for a persisted awaiting-payment order.
     *
     * @param  string  $merchantReference  Stable reference chosen by the trusted caller (<= 50 chars)
     * @param  string  $method  IKAPI internal payment method identifier
     *
     * @throws PaymentGatewayException
     */
    public function initiate(Order $order, string $merchantReference, string $method): GatewayInitiation;

    /**
     * Read provider-side status evidence. Read-only.
     *
     * @throws PaymentGatewayException
     */
    public function fetchStatus(string $merchantReference): GatewayStatus;

    /**
     * Verify the provider signature and parse notification evidence. Read-only.
     *
     * @param  array<string, mixed>  $payload
     *
     * @throws PaymentGatewayException
     */
    public function verifyNotification(array $payload): VerifiedNotification;
}
