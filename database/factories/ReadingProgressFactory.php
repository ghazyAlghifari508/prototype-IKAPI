<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\ReadingProgress;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * `position` is the opaque reader string from the prototype (page index).
 *
 * @extends Factory<ReadingProgress>
 */
class ReadingProgressFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->buyer(),
            'book_id' => Book::factory(),
            'position' => '0',
            'progress_percent' => 0,
            'last_read_at' => null,
            'completed_at' => null,
        ];
    }

    public function started(): static
    {
        return $this->state(fn () => [
            'position' => '1',
            'progress_percent' => 5,
            'last_read_at' => now()->subDay(),
        ]);
    }

    public function midway(): static
    {
        return $this->state(fn () => [
            'position' => '42',
            'progress_percent' => 45,
            'last_read_at' => now()->subHours(6),
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn () => [
            'position' => '100',
            'progress_percent' => 100,
            'last_read_at' => now()->subDays(3),
            'completed_at' => now()->subDays(3),
        ]);
    }
}
