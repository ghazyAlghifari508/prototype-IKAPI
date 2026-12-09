<?php

namespace App\Exceptions\Payments;

use RuntimeException;

/**
 * Finalization/fulfillment failure categories for G6.
 */
final class FulfillmentException extends RuntimeException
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
    public static function invalidEvidence(string $message, array $details = []): self
    {
        return new self('invalid_evidence', $message, $details);
    }

    /**
     * @param  array<string, mixed>  $details
     */
    public static function conflict(string $message, array $details = []): self
    {
        return new self('fulfillment_conflict', $message, $details);
    }
}
