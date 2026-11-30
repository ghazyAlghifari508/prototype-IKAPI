<?php

namespace App\Enums;

/**
 * orders.status lifecycle.
 */
enum OrderStatus: string
{
    case AwaitingPayment = 'awaiting_payment';
    case Paid = 'paid';
    case Cancelled = 'cancelled';
    case Expired = 'expired';

    public function isTerminal(): bool
    {
        return match ($this) {
            self::Paid, self::Cancelled, self::Expired => true, default => false
        };
    }

    public function isPayable(): bool
    {
        return $this === self::AwaitingPayment;
    }
}
