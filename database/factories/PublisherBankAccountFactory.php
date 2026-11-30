<?php

namespace Database\Factories;

use App\Models\PublisherBankAccount;
use App\Models\PublisherProfile;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PublisherBankAccount>
 */
class PublisherBankAccountFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'publisher_profile_id' => PublisherProfile::factory(),
            'bank_name' => fake()->randomElement(['BCA', 'Mandiri', 'BNI', 'BRI']),
            'account_number' => fake()->numerify('##########'),
            'account_holder' => Str::limit(fake()->company(), 20),
            'is_primary' => true,
            'verified_at' => now(),
        ];
    }
}
