<?php

namespace Database\Factories;

use App\Enums\BookStatus;
use App\Models\Book;
use App\Models\PublisherProfile;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Book>
 */
class BookFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = Str::title(fake()->unique()->sentence(4));

        return [
            'publisher_profile_id' => PublisherProfile::factory(),
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->numerify('####'),
            'author_name' => fake()->name(),
            'description' => fake()->paragraph(3),
            'price' => fake()->numberBetween(20, 120) * 1000,
            'discount_percent' => 0,
            'isbn' => fake()->isbn13(),
            'page_count' => fake()->numberBetween(80, 420),
            'cover_path' => 'covers/B'.fake()->numberBetween(1, 12).'.jpg',
            'preview_path' => null,
            'file_path' => null,
            'status' => BookStatus::Published,
            'published_at' => now()->subDays(7),
        ];
    }

    public function draft(): static
    {
        return $this->state(fn () => [
            'status' => BookStatus::Draft,
            'published_at' => null,
        ]);
    }

    public function published(): static
    {
        return $this->state(fn () => [
            'status' => BookStatus::Published,
            'published_at' => now()->subDays(7),
        ]);
    }

    public function takenDown(): static
    {
        return $this->state(fn () => [
            'status' => BookStatus::TakenDown,
            'published_at' => now()->subDays(30),
        ]);
    }

    public function archived(): static
    {
        return $this->state(fn () => [
            'status' => BookStatus::Archived,
            'published_at' => now()->subDays(90),
        ]);
    }

    public function discounted(int $percent): static
    {
        return $this->state(fn () => ['discount_percent' => $percent]);
    }
}
