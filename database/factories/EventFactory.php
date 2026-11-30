<?php

namespace Database\Factories;

use App\Enums\ContentStatus;
use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = Str::title(fake()->unique()->sentence(5));

        return [
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->numerify('####'),
            'description' => fake()->paragraph(2),
            'body' => fake()->paragraphs(3, true),
            'cover_path' => 'events/event-community.jpg',
            'starts_at' => now()->addDays(7),
            'ends_at' => now()->addDays(7)->addHours(2),
            'location' => 'Graha IKAPI Jawa Barat, Bandung',
            'fee' => 0,
            'status' => ContentStatus::Published,
            'created_by_user_id' => null,
            'published_at' => now()->subDay(),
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
            'starts_at' => now()->subDays(30),
            'ends_at' => now()->subDays(30)->addHours(3),
            'published_at' => now()->subDays(40),
        ]);
    }

    public function upcoming(): static
    {
        return $this->state(fn () => [
            'starts_at' => now()->addDays(7),
            'ends_at' => now()->addDays(7)->addHours(2),
        ]);
    }

    public function ongoing(): static
    {
        return $this->state(fn () => [
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDay(),
        ]);
    }

    public function past(): static
    {
        return $this->state(fn () => [
            'starts_at' => now()->subDays(30),
            'ends_at' => now()->subDays(30)->addHours(3),
            'published_at' => now()->subDays(45),
        ]);
    }
}
