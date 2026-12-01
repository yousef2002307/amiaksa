<?php

namespace Database\Factories;

use App\Enums\ProposalStatus;
use App\Models\JobPosting;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Proposal>
 */
class ProposalFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'job_posting_id' => JobPosting::factory(),
            'freelancer_id' => User::factory()->freelancer(),
            'price_halalas' => fake()->numberBetween(500, 10000) * 100,
            'delivery_days' => fake()->numberBetween(3, 30),
            'cover_letter' => fake()->paragraph(2),
            'status' => ProposalStatus::Pending,
        ];
    }

    public function accepted(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ProposalStatus::Accepted,
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ProposalStatus::Rejected,
        ]);
    }
}
