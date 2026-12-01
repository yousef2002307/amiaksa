<?php

namespace Database\Factories;

use App\Enums\MilestoneStatus;
use App\Enums\UserRole;
use App\Models\Milestone;
use App\Models\MilestoneAudit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MilestoneAudit>
 */
class MilestoneAuditFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'milestone_id' => Milestone::factory(),
            'actor_id' => User::factory()->client(),
            'actor_role' => UserRole::Client->value,
            'from_status' => MilestoneStatus::Pending,
            'to_status' => MilestoneStatus::Funding,
            'reason' => 'Initiated milestone payment',
            'metadata' => null,
            'created_at' => now(),
        ];
    }
}
