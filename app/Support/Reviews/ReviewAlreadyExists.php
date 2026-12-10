<?php

namespace App\Support\Reviews;

use RuntimeException;

/**
 * Raised when a buyer tries to review a book they have already reviewed (C-19 `409 already_reviewed`).
 */
final class ReviewAlreadyExists extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Anda sudah mengulas buku ini.');
    }
}
