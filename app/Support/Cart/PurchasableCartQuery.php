<?php

namespace App\Support\Cart;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\User;

/**
 * C-08 PurchasableCartQuery (provider: Falih, consumer: Ghazy checkout).
 *
 * Resolves the buyer's cart, or a selected subset of it, into validated lines priced from `books`
 * at query time. Read-only: checkout gets no write access to the cart through this class, and it
 * must revalidate inside its own transaction because prices and availability can change after this
 * returns (C-09).
 *
 * The buyer is always the authenticated user; `selected_book_ids` is only a filter and can never
 * reach into another buyer's cart. Anything not in the buyer's own cart is reported as `not_in_cart`.
 */
final class PurchasableCartQuery
{
    public const CURRENCY = 'IDR';

    /**
     * @param  list<int|string>|null  $selectedBookIds  null = the whole cart
     * @return array{
     *     cart_id: int|null,
     *     items: list<array<string, mixed>>,
     *     invalid_items: list<array{book_id: int, reason: string}>,
     *     subtotal: int,
     *     currency: string,
     *     can_checkout: bool,
     *     reason: string|null
     * }
     */
    public function resolve(User $buyer, ?array $selectedBookIds = null): array
    {
        $cart = Cart::query()->where('user_id', $buyer->id)->first();

        $lines = $cart === null
            ? collect()
            : CartItem::query()
                ->where('cart_id', $cart->id)
                ->with('book')
                ->orderBy('added_at')
                ->orderBy('id')
                ->get()
                ->keyBy('book_id');

        $selected = $selectedBookIds === null
            ? $lines->keys()->map(fn ($id): int => (int) $id)->all()
            : array_values(array_unique(array_map('intval', $selectedBookIds)));

        $items = [];
        $invalid = [];
        $subtotal = 0;

        foreach ($selected as $bookId) {
            $line = $lines->get($bookId);

            if ($line === null) {
                $invalid[] = ['book_id' => $bookId, 'reason' => 'not_in_cart'];

                continue;
            }

            $book = $line->book;

            if (! CartOperations::isPurchasable($book)) {
                $invalid[] = ['book_id' => $bookId, 'reason' => 'unavailable'];

                continue;
            }

            $unit = CartOperations::effectivePrice($book);
            $lineSubtotal = $unit * $line->quantity;
            $subtotal += $lineSubtotal;

            $items[] = [
                'book_id' => $book->id,
                'publisher_profile_id' => $book->publisher_profile_id,
                'book_title' => $book->title,
                'book_slug' => $book->slug,
                'unit_price' => $book->price,
                'discount_percent' => $book->discount_percent,
                'effective_unit_price' => $unit,
                'quantity' => $line->quantity,
                'line_subtotal' => $lineSubtotal,
            ];
        }

        $empty = $selected === [];

        return [
            'cart_id' => $cart?->id,
            'items' => $items,
            'invalid_items' => $invalid,
            'subtotal' => $subtotal,
            'currency' => self::CURRENCY,
            'can_checkout' => $items !== [] && $invalid === [],
            'reason' => $empty ? 'empty' : null,
        ];
    }
}
