<?php

namespace App\Enums;

/**
 * Role on the single users.role column (B2 D-01).
 */
enum UserRole: string
{
    case Buyer = 'buyer';
    case Publisher = 'publisher';
    case Admin = 'admin';
}
