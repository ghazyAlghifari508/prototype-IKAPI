<?php

namespace Database\Factories;

use App\Models\BuyerProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BuyerProfile>
 */
class BuyerProfileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->buyer(),
            'phone' => fake()->numerify('08##########'),
            'avatar_path' => null,
            'address' => fake()->streetAddress().', Bandung, Jawa Barat',
        ];
    }
}
