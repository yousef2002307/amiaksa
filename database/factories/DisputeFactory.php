<?php

namespace Database\Factories;

use App\Models\Dispute;
use App\Models\Milestone;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Dispute>
 */
class DisputeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'milestone_id' => Milestone::factory(),
            'opened_by' => User::factory()->client(),
            'reason' => fake()->sentence(8),
            'resolution' => null,
            'client_percent' => null,
            'freelancer_percent' => null,
            'resolved_by' => null,
            'resolution_notes' => null,
            'resolved_at' => null,
        ];
    }
}
