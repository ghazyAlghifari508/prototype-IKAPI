<?php

namespace Database\Factories;

use App\Enums\ContentStatus;
use App\Models\NewsArticle;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<NewsArticle>
 */
class NewsArticleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => Str::title(fake()->unique()->sentence(6)),
            'slug' => Str::slug(fake()->unique()->sentence(6)),
            'excerpt' => fake()->sentence(16),
            'body' => fake()->paragraphs(4, true),
            'cover_path' => 'events/article-digital-classic.jpg',
            'status' => ContentStatus::Published,
            'author_user_id' => null,
            'published_at' => now()->subDays(2),
        ];
    }

    public function draft(): static
    {
        return $this->state(fn () => [
            'status' => ContentStatus::Draft,
            'published_at' => null,
        ]);
    }

    public function archived(): static
    {
        return $this->state(fn () => [
            'status' => ContentStatus::Archived,
            'published_at' => now()->subDays(60),
        ]);
    }
}
