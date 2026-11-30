<?php

namespace Database\Factories;

use App\Enums\PublisherStatus;
use App\Models\PublisherProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PublisherProfile>
 */
class PublisherProfileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->company();

        return [
            'user_id' => User::factory()->publisher(),
            'publisher_name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numerify('####'),
            'pic_name' => fake()->name(),
            'phone' => fake()->numerify('022#######'),
            'address' => fake()->streetAddress().', Bandung, Jawa Barat',
            'ikapi_member_number' => fake()->unique()->numerify('###/JBA/####'),
            'logo_path' => null,
            'status' => PublisherStatus::Approved,
            'approved_at' => now(),
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => [
            'status' => PublisherStatus::Pending,
            'approved_at' => null,
        ]);
    }

    public function approved(): static
    {
        return $this->state(fn () => [
            'status' => PublisherStatus::Approved,
            'approved_at' => now(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn () => [
            'status' => PublisherStatus::Rejected,
            'approved_at' => null,
        ]);
    }
}
