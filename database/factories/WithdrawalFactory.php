<?php

namespace Database\Factories;

use App\Enums\WithdrawalStatus;
use App\Models\PublisherProfile;
use App\Models\User;
use App\Models\Withdrawal;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Withdrawal>
 */
class WithdrawalFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'publisher_profile_id' => PublisherProfile::factory(),
            'amount' => fake()->numberBetween(50, 500) * 1000,
            'status' => WithdrawalStatus::Requested,
            'bank_name' => 'BCA',
            'bank_account_number' => fake()->numerify('##########'),
            'bank_account_holder' => Str::limit(fake()->company(), 20),
            'requested_at' => now()->subDay(),
            'reviewed_by_user_id' => null,
            'reviewed_at' => null,
            'rejection_reason' => null,
            'completed_at' => null,
            'proof_path' => null,
        ];
    }

    public function underReview(): static
    {
        return $this->state(fn () => [
            'status' => WithdrawalStatus::UnderReview,
            'reviewed_by_user_id' => User::factory()->admin(),
            'reviewed_at' => now()->subHours(12),
        ]);
    }

    public function approved(): static
    {
        return $this->state(fn () => [
            'status' => WithdrawalStatus::Approved,
            'reviewed_by_user_id' => User::factory()->admin(),
            'reviewed_at' => now()->subHours(12),
        ]);
    }

    public function rejected(?string $reason = null): static
    {
        return $this->state(fn () => [
            'status' => WithdrawalStatus::Rejected,
            'reviewed_by_user_id' => User::factory()->admin(),
            'reviewed_at' => now()->subHours(12),
            'rejection_reason' => $reason ?? 'Rekening tujuan tidak dapat diverifikasi.',
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn () => [
            'status' => WithdrawalStatus::Completed,
            'reviewed_by_user_id' => User::factory()->admin(),
            'reviewed_at' => now()->subDays(2),
            'completed_at' => now()->subDay(),
            'proof_path' => 'development-synthetic/withdrawal-proof.pdf',
        ]);
    }
}
