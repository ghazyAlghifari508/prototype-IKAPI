<?php

namespace App\Exceptions\Payments;

use RuntimeException;

/**
 * Typed gateway failure so G4 can distinguish configuration, rejection,
 * uncertainty and provider availability.
 */
final class PaymentGatewayException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $details
     */
    private function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly array $details = [],
    ) {
        parent::__construct($message);
    }

    /**
     * @param  array<string, mixed>  $details
     */
    public static function make(string $code, string $message, array $details = []): self
    {
        return new self($code, $message, $details);
    }

    public static function configuration(string $message): self
    {
        return new self('configuration_error', $message);
    }

    public static function productionBlocked(): self
    {
        return new self('production_blocked', 'Midtrans production mode is disabled for G3.');
    }

    public static function invalidOrder(string $message): self
    {
        return new self('invalid_order', $message);
    }

    public static function invalidAmount(string $message): self
    {
        return new self('invalid_amount', $message);
    }

    public static function invalidMethod(string $method): self
    {
        return new self('invalid_method', 'Payment method is not supported.', ['method' => $method]);
    }

    public static function invalidReference(string $message = 'Invalid merchant reference.'): self
    {
        return new self('invalid_reference', $message);
    }

    public static function unknownOutcome(string $message = 'Provider outcome is unknown; do not retry blindly.'): self
    {
        return new self('unknown_outcome', $message);
    }

    public static function statusNotFound(string $reference): self
    {
        return new self('status_not_found', 'Provider has no transaction status for this reference yet.', ['merchant_reference' => $reference]);
    }

    /**
     * @param  array<string, mixed>  $details
     */
    public static function invalidResponse(string $message, array $details = []): self
    {
        return new self('invalid_response', $message, $details);
    }

    public static function invalidNotification(string $message): self
    {
        return new self('invalid_notification', $message);
    }
}
