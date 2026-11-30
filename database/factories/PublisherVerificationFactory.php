<?php

namespace Database\Factories;

use App\Models\PublisherProfile;
use App\Models\PublisherVerification;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PublisherVerification>
 */
class PublisherVerificationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'publisher_profile_id' => PublisherProfile::factory(),
            'decision' => 'approved',
            'reason' => null,
            'reviewed_by_user_id' => User::factory()->admin(),
            'reviewed_at' => now(),
        ];
    }

    public function approved(): static
    {
        return $this->state(fn () => [
            'decision' => 'approved',
            'reason' => null,
        ]);
    }

    public function rejected(?string $reason = null): static
    {
        return $this->state(fn () => [
            'decision' => 'rejected',
            'reason' => $reason ?? 'Dokumen legalitas penerbit belum lengkap.',
        ]);
    }
}
