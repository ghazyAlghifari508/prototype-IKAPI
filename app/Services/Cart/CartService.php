<?php

namespace App\Services\Cart;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Canonical read/write operations for the buyer cart.
 *
 * `summary()` is the only shape the UI consumes: amounts are always recomputed from the persisted
 * book rows, never from anything the browser sent.
 */
final class CartService
{
    /**
     * @return array{
     *     cart_id: int|null,
     *     count: int,
     *     subtotal: int,
     *     discount_total: int,
     *     service_fee: int,
     *     total: int,
     *     currency: string,
     *     items: list<array<string, mixed>>
     * }
     */
    public function summary(User $buyer, ?Cart $cart = null): array
    {
        $cart ??= Cart::query()->where('user_id', $buyer->id)->first();

        if (! $cart instanceof Cart) {
            return $this->empty();
        }

        /** @var Collection<int, CartItem> $items */
        $items = $cart->items()->with('book')->orderBy('id')->get();

        $rows = [];
        $subtotal = 0;

        foreach ($items as $item) {
            $book = $item->book;

            if ($book === null) {
                continue;
            }

            $unitPrice = (int) $book->price;
            $discount = (int) $book->discount_percent;
            $effective = intdiv($unitPrice * (100 - $discount), 100);
            $quantity = max(1, (int) $item->quantity);
            $lineTotal = $effective * $quantity;
            $subtotal += $lineTotal;

            $rows[] = [
                'cart_item_id' => (int) $item->id,
                'book_id' => (int) $book->id,
                'slug' => (string) $book->slug,
                'title' => (string) $book->title,
                'author' => (string) $book->author_name,
                'cover_path' => (string) ($book->cover_path ?? ''),
                'unit_price' => $unitPrice,
                'discount_percent' => $discount,
                'effective_unit_price' => $effective,
                'quantity' => $quantity,
                'line_total' => $lineTotal,
            ];
        }

        return [
            'cart_id' => (int) $cart->id,
            'count' => count($rows),
            'subtotal' => $subtotal,
            'discount_total' => 0,
            'service_fee' => 0,
            'total' => $subtotal,
            'currency' => 'IDR',
            'items' => $rows,
        ];
    }

    public function count(User $buyer): int
    {
        return (int) CartItem::query()
            ->whereHas('cart', static fn ($query) => $query->where('user_id', $buyer->id))
            ->count();
    }

    /**
     * @return array{created: bool, summary: array<string, mixed>}
     */
    public function add(User $buyer, int $bookId): array
    {
        return DB::transaction(function () use ($buyer, $bookId): array {
            $cart = Cart::query()->firstOrCreate(['user_id' => $buyer->id]);

            $existing = CartItem::query()
                ->where('cart_id', $cart->id)
                ->where('book_id', $bookId)
                ->first();

            if ($existing instanceof CartItem) {
                return ['created' => false, 'summary' => $this->summary($buyer, $cart)];
            }

            CartItem::query()->create([
                'cart_id' => $cart->id,
                'book_id' => $bookId,
                'quantity' => 1,
                'added_at' => now(),
            ]);

            return ['created' => true, 'summary' => $this->summary($buyer, $cart->refresh())];
        }, attempts: 3);
    }

    /**
     * @return array{removed: bool, summary: array<string, mixed>}
     */
    public function remove(User $buyer, int $bookId): array
    {
        $cart = Cart::query()->where('user_id', $buyer->id)->first();

        if (! $cart instanceof Cart) {
            return ['removed' => false, 'summary' => $this->empty()];
        }

        $removed = (bool) CartItem::query()
            ->where('cart_id', $cart->id)
            ->where('book_id', $bookId)
            ->delete();

        return ['removed' => $removed, 'summary' => $this->summary($buyer, $cart)];
    }

    /**
     * @return array{cart_id: null, count: 0, subtotal: 0, discount_total: 0, service_fee: 0, total: 0, currency: string, items: list<never>}
     */
    private function empty(): array
    {
        return [
            'cart_id' => null,
            'count' => 0,
            'subtotal' => 0,
            'discount_total' => 0,
            'service_fee' => 0,
            'total' => 0,
            'currency' => 'IDR',
            'items' => [],
        ];
    }
}
