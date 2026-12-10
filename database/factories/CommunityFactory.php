<?php

namespace Database\Factories;

use App\Models\Community;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Community>
 */
class CommunityFactory extends Factory
{
    protected $model = Community::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->company().' Literasi';

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numerify('###'),
            'focus' => fake()->randomElement(['fiksi', 'sejarah', 'filologi', 'sastra']),
            'focus_label' => fake()->randomElement(['Klub Baca Fiksi', 'Sejarah Priangan', 'Filologi & Aksara Kuno']),
            'location' => 'Bandung, Jawa Barat',
            'photo_path' => null,
            'summary' => fake()->sentence(12),
            'description' => fake()->paragraph(),
            'status' => Community::STATUS_ACTIVE,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['status' => Community::STATUS_INACTIVE]);
    }
}
