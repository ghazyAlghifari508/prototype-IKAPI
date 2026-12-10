<?php

namespace Database\Factories;

use App\Models\Community;
use App\Models\CommunityTopic;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<CommunityTopic>
 */
class CommunityTopicFactory extends Factory
{
    protected $model = CommunityTopic::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'community_id' => Community::factory(),
            'user_id' => null,
            'reference' => 'TPC-'.fake()->unique()->numerify('######'),
            'title' => Str::title(fake()->sentence(6)),
            'body' => fake()->paragraph(),
            'author_name' => fake()->name(),
            'status' => CommunityTopic::STATUS_PUBLISHED,
        ];
    }

    public function hidden(): static
    {
        return $this->state(fn (): array => ['status' => CommunityTopic::STATUS_HIDDEN]);
    }

    public function removed(): static
    {
        return $this->state(fn (): array => ['status' => CommunityTopic::STATUS_REMOVED]);
    }
}
