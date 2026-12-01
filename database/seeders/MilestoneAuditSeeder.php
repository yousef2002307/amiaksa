<?php

namespace Database\Seeders;

use App\Enums\MilestoneStatus;
use App\Enums\UserRole;
use App\Models\Milestone;
use App\Models\MilestoneAudit;
use Illuminate\Database\Seeder;

class MilestoneAuditSeeder extends Seeder
{
    public function run(): void
    {
        $milestones = Milestone::query()->with('contract')->orderBy('sequence')->get();

        foreach ($milestones as $milestone) {
            if ($milestone->audits()->exists()) {
                continue;
            }

            $clientId = $milestone->contract->client_id;
            $freelancerId = $milestone->contract->freelancer_id;

            MilestoneAudit::query()->create([
                'milestone_id' => $milestone->id,
                'actor_id' => $clientId,
                'actor_role' => UserRole::Client->value,
                'from_status' => null,
                'to_status' => MilestoneStatus::Pending,
                'reason' => 'Milestone created upon proposal acceptance',
                'created_at' => now()->subDays(3),
            ]);

            MilestoneAudit::query()->create([
                'milestone_id' => $milestone->id,
                'actor_id' => $clientId,
                'actor_role' => UserRole::Client->value,
                'from_status' => MilestoneStatus::Pending,
                'to_status' => MilestoneStatus::Funding,
                'reason' => 'Client initiated milestone escrow funding',
                'created_at' => now()->subDays(2),
            ]);

            MilestoneAudit::query()->create([
                'milestone_id' => $milestone->id,
                'actor_id' => null,
                'actor_role' => 'gateway_webhook',
                'from_status' => MilestoneStatus::Funding,
                'to_status' => MilestoneStatus::Funded,
                'reason' => "Payment confirmed (pay_seeded_milestone_{$milestone->sequence})",
                'created_at' => now()->subDays(2),
            ]);

            if ($milestone->status === MilestoneStatus::Disputed) {
                MilestoneAudit::query()->create([
                    'milestone_id' => $milestone->id,
                    'actor_id' => $freelancerId,
                    'actor_role' => UserRole::Freelancer->value,
                    'from_status' => MilestoneStatus::Funded,
                    'to_status' => MilestoneStatus::Submitted,
                    'reason' => 'Freelancer submitted milestone deliverable',
                    'created_at' => now()->subDay(),
                ]);

                MilestoneAudit::query()->create([
                    'milestone_id' => $milestone->id,
                    'actor_id' => $clientId,
                    'actor_role' => UserRole::Client->value,
                    'from_status' => MilestoneStatus::Submitted,
                    'to_status' => MilestoneStatus::Disputed,
                    'reason' => 'Client requested admin review on test coverage scope',
                    'created_at' => now()->subHours(12),
                ]);
            }
        }
    }
}
