<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Orders are monetary records. The default state is an empty awaiting-payment
 * order (schema-valid, no invented money); connected scenarios set totals with
 * withTotals() and their items explicitly.
 *
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reference' => 'DEV-ORD-'.fake()->unique()->numerify('########'),
            'buyer_user_id' => User::factory()->buyer(),
            'status' => OrderStatus::AwaitingPayment,
            'subtotal' => 0,
            'discount_total' => 0,
            'service_fee' => 0,
            'total' => 0,
            'currency' => 'IDR',
            'payment_expires_at' => now()->addDay(),
            'paid_at' => null,
            'cancelled_at' => null,
        ];
    }

    public function awaitingPayment(): static
    {
        return $this->state(fn () => [
            'status' => OrderStatus::AwaitingPayment,
            'paid_at' => null,
            'cancelled_at' => null,
        ]);
    }

    public function paid(): static
    {
        return $this->state(fn () => [
            'status' => OrderStatus::Paid,
            'paid_at' => now(),
            'cancelled_at' => null,
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => [
            'status' => OrderStatus::Cancelled,
            'paid_at' => null,
            'cancelled_at' => now(),
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn () => [
            'status' => OrderStatus::Expired,
            'paid_at' => null,
            'cancelled_at' => null,
            'payment_expires_at' => now()->subDay(),
        ]);
    }

    /**
     * Apply the approved order formula total = subtotal - discount + fee (I-08).
     */
    public function withTotals(int $subtotal, int $discount = 0, int $serviceFee = 0): static
    {
        return $this->state(fn () => [
            'subtotal' => $subtotal,
            'discount_total' => $discount,
            'service_fee' => $serviceFee,
            'total' => $subtotal - $discount + $serviceFee,
        ]);
    }
}
