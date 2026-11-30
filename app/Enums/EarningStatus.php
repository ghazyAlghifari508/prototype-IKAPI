<?php

namespace App\Enums;

/**
 * publisher_earnings.status.
 */
enum EarningStatus: string
{
    case Pending = 'pending';
    case Available = 'available';
    case Reserved = 'reserved';
    case Withdrawn = 'withdrawn';
    case Reversed = 'reversed';

    public function isWithdrawable(): bool
    {
        return $this === self::Available;
    }
}
