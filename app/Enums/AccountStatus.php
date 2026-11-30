<?php

namespace App\Enums;

/**
 * users.status lifecycle (B2 07 section 1).
 */
enum AccountStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Suspended = 'suspended';
}
