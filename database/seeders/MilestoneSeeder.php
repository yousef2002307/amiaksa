<?php

namespace Database\Seeders;

use App\Enums\MilestoneStatus;
use App\Models\Contract;
use App\Models\Milestone;
use Illuminate\Database\Seeder;

class MilestoneSeeder extends Seeder
{
    public function run(): void
    {
        $contract = Contract::query()->firstOrFail();

        Milestone::query()->firstOrCreate(
            ['contract_id' => $contract->id, 'sequence' => 1],
            [
                'title' => 'Phase 1: Core Schema & Ledger',
                'description' => 'Deliver database schema, migrations, and double-entry ledger.',
                'amount_halalas' => 150000,
                'status' => MilestoneStatus::Funded,
            ],
        );

        Milestone::query()->firstOrCreate(
            ['contract_id' => $contract->id, 'sequence' => 2],
            [
                'title' => 'Phase 2: API Endpoints & Tests',
                'description' => 'Deliver full REST API and automated test suite.',
                'amount_halalas' => 150000,
                'status' => MilestoneStatus::Disputed,
                'deliverable_notes' => 'Submitted API endpoints in repository.',
                'submitted_at' => now()->subDay(),
            ],
        );
    }
}
