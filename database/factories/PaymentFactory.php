<?php

namespace Database\Factories;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use Database\Factories\Concerns\ResolvesFactoryParents;
use Illuminate\Database\Eloquent\Factories\Factory;
use RuntimeException;

/**
 * Status here is persisted payment state only. paid() never marks the order
 * paid, grants entitlements, or creates publisher earnings.
 *
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    use ResolvesFactoryParents;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory()->paid()->withTotals(45000),
            'provider' => 'midtrans',
            'merchant_reference' => 'DEV-PAY-'.fake()->unique()->numerify('########'),
            'gateway_transaction_id' => null,
            'method' => fake()->randomElement(['qris', 'bca_va', 'gopay']),
            'amount' => function (array $attributes): int {
                $total = $this->order($attributes['order_id'])->total;

                if ($total <= 0) {
                    throw new RuntimeException('Payment factory needs an order with a positive total.');
                }

                return $total;
            },
            'currency' => 'IDR',
            'status' => PaymentStatus::Pending,
            'gateway_status' => 'pending',
            'expires_at' => now()->addDay(),
            'paid_at' => null,
            'last_verified_at' => null,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => [
            'status' => PaymentStatus::Pending,
            'gateway_status' => 'pending',
            'paid_at' => null,
            'last_verified_at' => null,
        ]);
    }

    public function paid(): static
    {
        return $this->state(fn () => [
            'status' => PaymentStatus::Paid,
            'gateway_status' => 'settlement',
            'paid_at' => now(),
            'last_verified_at' => now(),
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn () => [
            'status' => PaymentStatus::Failed,
            'gateway_status' => 'deny',
            'paid_at' => null,
            'last_verified_at' => now(),
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn () => [
            'status' => PaymentStatus::Expired,
            'gateway_status' => 'expire',
            'expires_at' => now()->subDay(),
            'paid_at' => null,
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => [
            'status' => PaymentStatus::Cancelled,
            'gateway_status' => 'cancel',
            'paid_at' => null,
        ]);
    }
}
