<?php

namespace Database\Seeders;

use App\Enums\ProposalStatus;
use App\Models\JobPosting;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Database\Seeder;

class ProposalSeeder extends Seeder
{
    public function run(): void
    {
        $closedJob = JobPosting::query()->where('title', 'Build Escrow & Ledger API')->firstOrFail();
        $openJob = JobPosting::query()->where('title', 'Mobile App UI Prototype')->firstOrFail();
        $freelancer1 = User::query()->where('email', 'freelancer@amiaksa.test')->firstOrFail();
        $freelancer2 = User::query()->where('email', 'freelancer2@amiaksa.test')->firstOrFail();

        Proposal::query()->firstOrCreate(
            ['job_posting_id' => $closedJob->id, 'freelancer_id' => $freelancer1->id],
            [
                'price_halalas' => 300000,
                'delivery_days' => 14,
                'cover_letter' => 'Experienced backend engineer specializing in financial ledgers and Laravel.',
                'status' => ProposalStatus::Accepted,
            ],
        );

        Proposal::query()->firstOrCreate(
            ['job_posting_id' => $closedJob->id, 'freelancer_id' => $freelancer2->id],
            [
                'price_halalas' => 350000,
                'delivery_days' => 20,
                'cover_letter' => 'Full-stack engineer available to start immediately.',
                'status' => ProposalStatus::Rejected,
            ],
        );

        Proposal::query()->firstOrCreate(
            ['job_posting_id' => $openJob->id, 'freelancer_id' => $freelancer1->id],
            [
                'price_halalas' => 450000,
                'delivery_days' => 10,
                'cover_letter' => 'Can deliver clickable prototypes in 10 days.',
                'status' => ProposalStatus::Pending,
            ],
        );
    }
}
