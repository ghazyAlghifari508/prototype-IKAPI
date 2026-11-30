<?php

namespace Database\Factories;

use App\Models\AdminAuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AdminAuditLog>
 */
class AdminAuditLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'actor_user_id' => User::factory()->admin(),
            'action' => fake()->randomElement(['publisher.approved', 'publisher.rejected', 'book.taken_down', 'review.hidden', 'withdrawal.approved']),
            'target_type' => null,
            'target_id' => null,
            'meta' => ['source' => 'development-factory'],
        ];
    }
}
