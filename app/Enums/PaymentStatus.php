<?php

namespace App\Enums;

/**
 * payments.status (internal, normalized). Raw gateway status stays a plain string.
 */
enum PaymentStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Failed = 'failed';
    case Expired = 'expired';
    case Cancelled = 'cancelled';

    public function isTerminal(): bool
    {
        return $this !== self::Pending;
    }

    public function isSuccessful(): bool
    {
        return $this === self::Paid;
    }
}
