<?php

namespace App\Enums;

/**
 * withdrawals.status lifecycle.
 */
enum WithdrawalStatus: string
{
    case Requested = 'requested';
    case UnderReview = 'under_review';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Completed = 'completed';

    public function isTerminal(): bool
    {
        return match ($this) {
            self::Rejected, self::Completed => true, default => false
        };
    }

    public function isOpen(): bool
    {
        return ! $this->isTerminal();
    }
}
