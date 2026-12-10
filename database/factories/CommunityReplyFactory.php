<?php

namespace Database\Factories;

use App\Models\CommunityReply;
use App\Models\CommunityTopic;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CommunityReply>
 */
class CommunityReplyFactory extends Factory
{
    protected $model = CommunityReply::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'topic_id' => CommunityTopic::factory(),
            'parent_id' => null,
            'user_id' => null,
            'reference' => 'RPL-'.fake()->unique()->numerify('######'),
            'body' => fake()->paragraph(),
            'author_name' => fake()->name(),
            'status' => CommunityReply::STATUS_PUBLISHED,
        ];
    }

    public function hidden(): static
    {
        return $this->state(fn (): array => ['status' => CommunityReply::STATUS_HIDDEN]);
    }

    public function removed(): static
    {
        return $this->state(fn (): array => ['status' => CommunityReply::STATUS_REMOVED]);
    }
}
