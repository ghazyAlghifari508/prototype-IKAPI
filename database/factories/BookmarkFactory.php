<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\Bookmark;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Bookmark>
 */
class BookmarkFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->buyer(),
            'book_id' => Book::factory(),
            'position' => (string) fake()->numberBetween(1, 120),
            'label' => fake()->words(3, true),
        ];
    }
}
