<?php

namespace App\Support\Payments;

/**
 * Human-readable labels for the internal payment method codes. The stored code
 * is authoritative; this only maps it to existing buyer-facing copy.
 */
final class PaymentMethodLabel
{
    /** @var array<string, string> */
    private const LABELS = [
        'qris' => 'QRIS',
        'va_bca' => 'BCA Virtual Account',
        'va_bni' => 'BNI Virtual Account',
        'va_bri' => 'BRI Virtual Account',
        'va_mandiri' => 'Mandiri Bill Payment',
        'shopeepay' => 'ShopeePay',
        'credit_card' => 'Kartu Kredit / Debit',
    ];

    public static function for(?string $method): string
    {
        if ($method === null || $method === '') {
            return 'Belum dipilih';
        }

        return self::LABELS[$method] ?? ucfirst(str_replace('_', ' ', $method));
    }
}
