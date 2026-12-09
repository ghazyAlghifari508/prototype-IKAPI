<?php

namespace App\Services\Checkout;

use App\Enums\BookStatus;
use App\Models\Book;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\User;
use App\Support\Payments\PrototypePaymentMode;

/**
 * Minimal demo cart for the prototype payment mode.
 *
 * The production cart UI is still fixture-backed (owner: Falih). In prototype
 * mode this prepares the canonical Cart/CartItem rows that the existing G1/G2
 * checkout services require, and then reads the cart back from the database.
 * It never creates a second cart system and does nothing outside prototype mode.
 */
final class PrototypeCart
{
    /** @var list<string> */
    private const DEMO_SLUGS = [
        'laskar-aksara-pasundan',
        'pendidikan-karakter-sunda',
    ];

    /**
     * @return array<int, Book>|null null = prototype mode off (render static fixture)
     */
    public function booksFor(User $buyer): ?array
    {
        if (! PrototypePaymentMode::enabled()) {
            return null;
        }

        $cart = Cart::query()->where('user_id', $buyer->id)->first();

        if (! $cart instanceof Cart) {
            if (Order::query()->where('buyer_user_id', $buyer->id)->exists()) {
                return [];
            }

            $cart = Cart::query()->create(['user_id' => $buyer->id]);
            $this->seedDemoItems($cart);
        }

        return $cart->items()
            ->with('book')
            ->orderBy('id')
            ->get()
            ->map(static fn (CartItem $item): ?Book => $item->book)
            ->filter()
            ->values()
            ->all();
    }

    private function seedDemoItems(Cart $cart): void
    {
        $books = Book::query()
            ->whereIn('slug', self::DEMO_SLUGS)
            ->where('status', BookStatus::Published)
            ->orderBy('id')
            ->get();

        foreach ($books as $book) {
            CartItem::query()->firstOrCreate(
                ['cart_id' => $cart->id, 'book_id' => $book->id],
                ['quantity' => 1, 'added_at' => now()],
            );
        }
    }
}
