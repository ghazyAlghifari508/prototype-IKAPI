<?php

namespace App\Enums;

/**
 * reviews.status moderation visibility.
 */
enum ReviewStatus: string
{
    case Published = 'published';
    case Hidden = 'hidden';
    case Removed = 'removed';

    public function isVisible(): bool
    {
        return $this === self::Published;
    }
}
