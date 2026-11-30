<?php

namespace App\Enums;

/**
 * book_entitlements.status.
 */
enum EntitlementStatus: string
{
    case Active = 'active';
    case Revoked = 'revoked';

    public function isActive(): bool
    {
        return $this === self::Active;
    }
}
