<?php

namespace App\Exceptions\Checkout;

use RuntimeException;

/**
 * Domain failure for the checkout flow, mapped to the B3 JSON error contract.
 */
final class CheckoutException extends RuntimeException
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

    public static function cartEmpty(): self
    {
        return new self('cart_empty', 409, 'Keranjang Anda masih kosong.');
    }

    /**
     * @param  list<array{book_id: int, reason: string}>  $invalidItems
     */
    public static function invalidItems(array $invalidItems): self
    {
        return new self(
            'invalid_items',
            409,
            'Beberapa buku yang dipilih sudah tidak tersedia.',
            ['invalid_items' => $invalidItems],
        );
    }

    /**
     * @param  array<string, mixed>  $summary
     */
    public static function priceChanged(array $summary): self
    {
        return new self(
            'price_changed',
            409,
            'Harga buku berubah. Silakan periksa kembali pesanan Anda.',
            ['checkout' => $summary],
        );
    }

    /**
     * @param  array<string, mixed>  $details
     */
    public static function conflict(string $message, array $details = []): self
    {
        return new self('checkout_conflict', 409, $message, $details);
    }

    /**
     * @param  array<string, mixed>  $details
     */
    public static function invalidRequest(string $message, array $details = []): self
    {
        return new self('validation_failed', 422, $message, $details);
    }
}
