<?php

namespace Database\Factories;

use App\Enums\WithdrawalStatus;
use App\Models\Withdrawal;
use App\Models\WithdrawalStatusHistory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WithdrawalStatusHistory>
 */
class WithdrawalStatusHistoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'withdrawal_id' => Withdrawal::factory(),
            'from_status' => null,
            'to_status' => WithdrawalStatus::Requested,
            'actor_user_id' => null,
            'reason' => null,
        ];
    }
}
