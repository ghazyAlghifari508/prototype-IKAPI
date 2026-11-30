<?php

namespace Database\Factories;

use App\Enums\EntitlementStatus;
use App\Models\Book;
use App\Models\BookEntitlement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookEntitlement>
 */
class BookEntitlementFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->buyer(),
            'book_id' => Book::factory(),
            'order_item_id' => null,
            'status' => EntitlementStatus::Active,
            'granted_at' => now(),
            'revoked_at' => null,
        ];
    }

    public function revoked(): static
    {
        return $this->state(fn () => [
            'status' => EntitlementStatus::Revoked,
            'revoked_at' => now(),
        ]);
    }
}
