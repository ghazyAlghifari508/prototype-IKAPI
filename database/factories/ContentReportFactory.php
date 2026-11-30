<?php

namespace Database\Factories;

use App\Enums\ReportStatus;
use App\Models\Book;
use App\Models\ContentReport;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContentReport>
 */
class ContentReportFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reporter_user_id' => User::factory()->buyer(),
            'target_type' => 'book',
            'target_id' => fn (): int => Book::factory()->create()->id,
            'reason' => fake()->randomElement(['inaccurate', 'inappropriate', 'broken_file', 'other']),
            'details' => fake()->sentence(10),
            'status' => ReportStatus::Pending,
            'handled_by_user_id' => null,
            'handled_at' => null,
        ];
    }

    public function forBook(Book $book): static
    {
        return $this->state(fn () => [
            'target_type' => 'book',
            'target_id' => $book->id,
        ]);
    }

    public function forReview(Review $review): static
    {
        return $this->state(fn () => [
            'target_type' => 'review',
            'target_id' => $review->id,
        ]);
    }

    public function actioned(): static
    {
        return $this->state(fn () => [
            'status' => ReportStatus::Actioned,
            'handled_by_user_id' => User::factory()->admin(),
            'handled_at' => now(),
        ]);
    }

    public function dismissed(): static
    {
        return $this->state(fn () => [
            'status' => ReportStatus::Dismissed,
            'handled_by_user_id' => User::factory()->admin(),
            'handled_at' => now(),
        ]);
    }
}
