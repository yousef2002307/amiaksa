<?php

namespace Database\Seeders;

use App\Enums\MilestoneStatus;
use App\Models\Dispute;
use App\Models\Milestone;
use Illuminate\Database\Seeder;

class DisputeSeeder extends Seeder
{
    public function run(): void
    {
        $disputedMilestone = Milestone::query()
            ->with('contract')
            ->where('status', MilestoneStatus::Disputed)
            ->firstOrFail();

        Dispute::query()->firstOrCreate(
            ['milestone_id' => $disputedMilestone->id],
            [
                'opened_by' => $disputedMilestone->contract->client_id,
                'reason' => 'Client requested admin review on test coverage scope',
            ],
        );
    }
}
