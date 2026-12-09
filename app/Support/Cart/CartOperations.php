<?php

namespace App\Support\Cart;

use App\Enums\BookStatus;
use App\Models\Book;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * C-07 CartOperations: the single writer of cart contents (owner: Falih).
 *
 * Identity always comes from the authenticated buyer passed in by the controller. Prices returned
 * by view() are display values only; checkout (C-09) must re-read prices from `books` itself.
 */
final class CartOperations
{
    /** E-book licenses are single-copy (D-22). */
    public const E_BOOK_QUANTITY = 1;

    /**
     * C-04 "purchasable": published and has a deliverable file. A valid price is guaranteed by the
     * schema (unsigned integer column), so it needs no runtime check.
     *
     * NOTE: development seed books currently have file_path = null (CatalogSeeder), so under this
     * contract rule none of them is purchasable until a file is attached. See the FL1 handoff.
     */
    public static function isPurchasable(Book $book): bool
    {
        // file_path is hidden from serialization but still readable on the model.
        return $book->status === BookStatus::Published
            && is_string($book->file_path) && $book->file_path !== '';
    }

    /**
     * Price after discount, in whole rupiah. Display only.
     */
    public static function effectivePrice(Book $book): int
    {
        $discount = max(0, min(100, (int) $book->discount_percent));

        return intdiv((int) $book->price * (100 - $discount), 100);
    }

    /**
     * Create the buyer's single cart on first use. Safe against two tabs creating it at once.
     */
    public function cartFor(User $buyer): Cart
    {
        try {
            return Cart::query()->firstOrCreate(['user_id' => $buyer->id]);
        } catch (UniqueConstraintViolationException) {
            return Cart::query()->where('user_id', $buyer->id)->firstOrFail();
        }
    }

    /**
     * Idempotent add: adding the same book twice leaves one line with quantity 1.
     *
     * The caller must have verified that the book is purchasable (409 otherwise).
     */
    public function add(User $buyer, Book $book): CartItem
    {
        return DB::transaction(function () use ($buyer, $book): CartItem {
            $cart = $this->cartFor($buyer);

            CartItem::query()->upsert(
                [[
                    'cart_id' => $cart->id,
                    'book_id' => $book->id,
                    'quantity' => self::E_BOOK_QUANTITY,
                    'added_at' => now(),
                ]],
                ['cart_id', 'book_id'],
                ['quantity'],
            );

            return CartItem::query()
                ->where('cart_id', $cart->id)
                ->where('book_id', $book->id)
                ->firstOrFail();
        });
    }

    /**
     * Idempotent remove: removing a book that is not in the cart is not an error.
     * Only ever touches the buyer's own cart, whatever the book id.
     */
    public function remove(User $buyer, int $bookId): void
    {
        $cart = Cart::query()->where('user_id', $buyer->id)->first();

        if ($cart === null) {
            return;
        }

        CartItem::query()
            ->where('cart_id', $cart->id)
            ->where('book_id', $bookId)
            ->delete();
    }

    /**
     * Canonical cart read model for the cart page and AJAX responses.
     *
     * Unavailable books (taken down, archived, no file) stay listed but flagged, and are excluded
     * from the subtotal (B3 decision for C-07).
     *
     * @return array{cart_id: int|null, items: list<array<string, mixed>>, count: int, subtotal: int}
     */
    public function view(User $buyer): array
    {
        $cart = Cart::query()->where('user_id', $buyer->id)->first();

        if ($cart === null) {
            return ['cart_id' => null, 'items' => [], 'count' => 0, 'subtotal' => 0];
        }

        $lines = CartItem::query()
            ->where('cart_id', $cart->id)
            ->with('book.publisherProfile')
            ->orderBy('added_at')
            ->orderBy('id')
            ->get();

        $items = [];
        $subtotal = 0;

        foreach ($lines as $line) {
            $book = $line->book;
            $available = self::isPurchasable($book);
            $price = self::effectivePrice($book);

            if ($available) {
                $subtotal += $price * $line->quantity;
            }

            $items[] = [
                'book_id' => $book->id,
                'slug' => $book->slug,
                'title' => $book->title,
                'author_name' => $book->author_name,
                'cover_path' => $book->cover_path,
                'price' => $price,
                'quantity' => $line->quantity,
                'available' => $available,
            ];
        }

        return [
            'cart_id' => $cart->id,
            'items' => $items,
            'count' => count($items),
            'subtotal' => $subtotal,
        ];
    }
}
