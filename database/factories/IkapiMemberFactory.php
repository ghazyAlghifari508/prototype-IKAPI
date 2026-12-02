<?php

namespace Database\Factories;

use App\Models\IkapiMember;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IkapiMember>
 */
class IkapiMemberFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'member_number' => fake()->unique()->numerify('###/JBA/20##'),
            'publisher_name' => fake()->unique()->company(),
            'city' => 'Bandung',
            'status' => IkapiMember::STATUS_ACTIVE,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['status' => 'inactive']);
    }
}
