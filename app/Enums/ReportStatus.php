<?php

namespace App\Enums;

/**
 * content_reports.status.
 */
enum ReportStatus: string
{
    case Pending = 'pending';
    case Actioned = 'actioned';
    case Dismissed = 'dismissed';

    public function isOpen(): bool
    {
        return $this === self::Pending;
    }
}
