<?php

namespace App\Exceptions\Checkout;

use RuntimeException;

/**
 * Application-level payment-initiation failure with a B3 JSON error code.
 */
final class PaymentException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $details
     */
    private function __construct(
        public readonly string $errorCode,
        public readonly int $status,
        string $message,
        public readonly array $details = [],
    ) {
        parent::__construct($message);
    }

    /**
     * @param  array<string, mixed>  $details
     */
    public static function make(string $code, int $status, string $message, array $details = []): self
    {
        return new self($code, $status, $message, $details);
    }

    public static function orderNotPayable(string $message = 'Pesanan ini tidak dapat dibayar.'): self
    {
        return new self('order_not_payable', 409, $message);
    }

    public static function invalidMethod(): self
    {
        return new self('invalid_method', 422, 'Metode pembayaran tidak didukung.');
    }

    /**
     * @param  array<string, mixed>  $details
     */
    public static function inProgress(array $details): self
    {
        return new self('payment_in_progress', 409, 'Masih ada sesi pembayaran aktif untuk pesanan ini.', $details);
    }

    public static function notFound(): self
    {
        return new self('not_found', 404, 'Pesanan atau pembayaran tidak ditemukan.');
    }

    /**
     * @param  array<string, mixed>  $details
     */
    public static function gatewayUnavailable(string $message = 'Gateway pembayaran sedang tidak tersedia.', array $details = []): self
    {
        return new self('gateway_unavailable', 502, $message, $details);
    }

    /**
     * @param  array<string, mixed>  $details
     */
    public static function invalidResponse(string $message = 'Respons gateway tidak valid.', array $details = []): self
    {
        return new self('invalid_response', 502, $message, $details);
    }
}
