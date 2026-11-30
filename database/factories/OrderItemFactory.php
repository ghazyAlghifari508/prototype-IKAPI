<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\Order;
use App\Models\OrderItem;
use Database\Factories\Concerns\ResolvesFactoryParents;
use Illuminate\Database\Eloquent\Factories\Factory;
use RuntimeException;

/**
 * Snapshot fields follow the book unless the caller provides explicit values
 * (historical price scenarios). Publisher attribution always comes from the
 * book that is actually attached.
 *
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    use ResolvesFactoryParents;

    /**
     * Keep a shell order coherent when the item factory created that order.
     * Orders with an explicit positive total (seeded scenarios) are untouched.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (OrderItem $item): void {
            $item->loadMissing('order');

            if ($item->order === null || $item->order->total !== 0) {
                return;
            }

            $order = $item->order;
            $subtotal = (int) $order->items()->sum('subtotal');

            $order->forceFill([
                'subtotal' => $subtotal,
                'total' => $subtotal - $order->discount_total + $order->service_fee,
            ])->save();
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'book_id' => Book::factory(),
            'publisher_profile_id' => function (array $attributes): int {
                return $this->book($attributes['book_id'])->publisher_profile_id;
            },
            'book_title' => function (array $attributes): string {
                return $this->book($attributes['book_id'])->title;
            },
            'book_slug' => function (array $attributes): string {
                return $this->book($attributes['book_id'])->slug;
            },
            'unit_price' => function (array $attributes): int {
                return $this->book($attributes['book_id'])->price;
            },
            'quantity' => 1,
            'discount_amount' => 0,
            'subtotal' => function (array $attributes): int {
                $subtotal = ($attributes['unit_price'] * $attributes['quantity']) - $attributes['discount_amount'];

                if ($subtotal < 0) {
                    throw new RuntimeException('Order item discount cannot exceed the line total.');
                }

                return $subtotal;
            },
            'platform_fee_amount' => null,
            'publisher_earning_amount' => null,
        ];
    }
}
