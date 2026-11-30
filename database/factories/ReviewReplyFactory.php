<?php

namespace Database\Factories;

use App\Models\Review;
use App\Models\ReviewReply;
use Database\Factories\Concerns\ResolvesFactoryParents;
use Illuminate\Database\Eloquent\Factories\Factory;
use RuntimeException;

/**
 * The reply always belongs to the publisher that owns the reviewed book.
 *
 * @extends Factory<ReviewReply>
 */
class ReviewReplyFactory extends Factory
{
    use ResolvesFactoryParents;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'review_id' => Review::factory(),
            'publisher_profile_id' => function (array $attributes): int {
                $book = $this->review($attributes['review_id'])->book;

                if ($book === null) {
                    throw new RuntimeException('Review reply needs a reviewed book.');
                }

                return $book->publisher_profile_id;
            },
            'body' => fake()->sentence(14),
        ];
    }
}
