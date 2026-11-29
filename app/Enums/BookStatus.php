<?php

namespace App\Enums;

/**
 * books.status lifecycle.
 */
enum BookStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case TakenDown = 'taken_down';
    case Archived = 'archived';
}
