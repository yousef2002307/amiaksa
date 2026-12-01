<?php

namespace Database\Seeders;

use App\Enums\JobPostingStatus;
use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Database\Seeder;

class JobPostingSeeder extends Seeder
{
    public function run(): void
    {
        $client = User::query()->where('email', 'client@amiaksa.test')->firstOrFail();

        JobPosting::query()->firstOrCreate(
            ['title' => 'Build Escrow & Ledger API'],
            [
                'client_id' => $client->id,
                'description' => 'Design and implement a REST API with double-entry escrow accounting.',
                'budget_halalas' => 300000,
                'status' => JobPostingStatus::Closed,
            ],
        );

        JobPosting::query()->firstOrCreate(
            ['title' => 'Mobile App UI Prototype'],
            [
                'client_id' => $client->id,
                'description' => 'Create interactive prototype screens for client and freelancer dashboards.',
                'budget_halalas' => 500000,
                'status' => JobPostingStatus::Open,
            ],
        );
    }
}
