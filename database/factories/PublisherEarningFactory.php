<?php

namespace Database\Factories;

use App\Enums\EarningStatus;
use App\Models\OrderItem;
use App\Models\PublisherEarning;
use Database\Factories\Concerns\ResolvesFactoryParents;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Fee stays at the schema default 0 until D-12 is approved; net follows the
 * enforced CHECK net = gross - fee. This is an accounting placeholder, not a
 * revenue-share policy claim.
 *
 * @extends Factory<PublisherEarning>
 */
class PublisherEarningFactory extends Factory
{
    use ResolvesFactoryParents;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_item_id' => OrderItem::factory(),
            'publisher_profile_id' => function (array $attributes): int {
                return $this->orderItem($attributes['order_item_id'])->publisher_profile_id;
            },
            'gross_amount' => function (array $attributes): int {
                return $this->orderItem($attributes['order_item_id'])->subtotal;
            },
            'platform_fee_amount' => 0,
            'net_amount' => function (array $attributes): int {
                return $attributes['gross_amount'] - $attributes['platform_fee_amount'];
            },
            'status' => EarningStatus::Pending,
            'available_at' => null,
            'withdrawal_id' => null,
        ];
    }

    public function available(): static
    {
        return $this->state(fn () => [
            'status' => EarningStatus::Available,
            'available_at' => now(),
        ]);
    }

    public function reserved(): static
    {
        return $this->state(fn () => [
            'status' => EarningStatus::Reserved,
            'available_at' => now(),
        ]);
    }

    public function withdrawn(): static
    {
        return $this->state(fn () => [
            'status' => EarningStatus::Withdrawn,
            'available_at' => now(),
        ]);
    }

    public function reversed(): static
    {
        return $this->state(fn () => [
            'status' => EarningStatus::Reversed,
        ]);
    }
}
