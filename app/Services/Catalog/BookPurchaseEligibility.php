<?php

namespace App\Services\Catalog;

use App\Enums\BookStatus;
use App\Models\Book;

/**
 * Single source of truth for the two different questions the store asks about a book.
 *
 * publicVisible(): may an anonymous visitor see the book in the catalog and open its detail page.
 * purchasable():   can the book be added to a cart and later checked out.
 *
 * Both mirror the existing G1 rules (`CheckoutCartQuery`); keeping them here means the catalog,
 * the cart and the checkout cannot drift apart again.
 */
final class BookPurchaseEligibility
{
    public function publicVisible(Book $book): bool
    {
        return $book->status === BookStatus::Published;
    }

    public function purchasable(Book $book): bool
    {
        if (! $this->publicVisible($book)) {
            return false;
        }

        if (trim((string) $book->file_path) === '') {
            return false;
        }

        if ((int) $book->price <= 0) {
            return false;
        }

        return (int) $book->discount_percent <= 100;
    }

    public function effectiveUnitPrice(Book $book): int
    {
        $discount = (int) $book->discount_percent;

        return intdiv((int) $book->price * (100 - $discount), 100);
    }
}
