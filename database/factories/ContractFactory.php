<?php

namespace Database\Factories;

use App\Enums\ContractStatus;
use App\Models\Contract;
use App\Models\JobPosting;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Contract>
 */
class ContractFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'job_posting_id' => JobPosting::factory()->closed(),
            'proposal_id' => Proposal::factory()->accepted(),
            'client_id' => User::factory()->client(),
            'freelancer_id' => User::factory()->freelancer(),
            'total_halalas' => 100000,
            'status' => ContractStatus::Active,
        ];
    }
}
