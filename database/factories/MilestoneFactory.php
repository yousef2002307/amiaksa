<?php

namespace Database\Factories;

use App\Enums\MilestoneStatus;
use App\Models\Contract;
use App\Models\Milestone;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Milestone>
 */
class MilestoneFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'contract_id' => Contract::factory(),
            'sequence' => 1,
            'title' => fake()->sentence(4),
            'description' => fake()->sentence(10),
            'amount_halalas' => 100000,
            'status' => MilestoneStatus::Pending,
        ];
    }
}
