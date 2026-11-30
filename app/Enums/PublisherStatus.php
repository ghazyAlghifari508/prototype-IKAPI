<?php

namespace App\Enums;

/**
 * publisher_profiles.status approval lifecycle.
 */
enum PublisherStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
}
