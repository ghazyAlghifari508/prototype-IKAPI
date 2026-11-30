<?php

namespace Database\Factories;

use App\Enums\ReviewStatus;
use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Review>
 */
class ReviewFactory extends Factory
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
            'rating' => fake()->numberBetween(3, 5),
            'comment' => fake()->sentence(12),
            'status' => ReviewStatus::Published,
            'published_at' => now(),
        ];
    }

    public function hidden(): static
    {
        return $this->state(fn () => [
            'status' => ReviewStatus::Hidden,
            'published_at' => now()->subDay(),
        ]);
    }

    public function removed(): static
    {
        return $this->state(fn () => [
            'status' => ReviewStatus::Removed,
            'published_at' => null,
        ]);
    }
}
