<?php

namespace Database\Seeders;

use App\Enums\ContractStatus;
use App\Enums\ProposalStatus;
use App\Models\Contract;
use App\Models\Proposal;
use Illuminate\Database\Seeder;

class ContractSeeder extends Seeder
{
    public function run(): void
    {
        $acceptedProposal = Proposal::query()
            ->where('status', ProposalStatus::Accepted)
            ->firstOrFail();

        Contract::query()->firstOrCreate(
            ['proposal_id' => $acceptedProposal->id],
            [
                'job_posting_id' => $acceptedProposal->job_posting_id,
                'client_id' => $acceptedProposal->jobPosting->client_id,
                'freelancer_id' => $acceptedProposal->freelancer_id,
                'total_halalas' => $acceptedProposal->price_halalas,
                'status' => ContractStatus::Active,
            ],
        );
    }
}
