<?php

namespace Tests\Feature;

use App\Enums\MilestoneStatus;
use App\Models\Contract;
use App\Models\Dispute;
use App\Models\JobPosting;
use App\Models\Milestone;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_role_and_ownership_authorization_is_enforced(): void
    {
        $clientA = User::factory()->client()->create();
        $clientB = User::factory()->client()->create();
        $freelancer = User::factory()->freelancer()->create();
        $admin = User::factory()->admin()->create();

        $job = JobPosting::factory()->create(['client_id' => $clientA->id]);
        $proposal = Proposal::factory()->create([
            'job_posting_id' => $job->id,
            'freelancer_id' => $freelancer->id,
            'price_halalas' => 50000,
        ]);

        // Freelancer cannot post a job or accept a proposal.
        $this->actingAs($freelancer)->postJson('/api/jobs', [
            'title' => 'Unauthorized Job',
            'description' => 'Should be forbidden for freelancers.',
            'budget_halalas' => 50000,
        ])->assertForbidden();

        $this->actingAs($freelancer)->postJson("/api/proposals/{$proposal->id}/accept", [
            'milestones' => [['title' => 'M1', 'amount_halalas' => 50000]],
        ])->assertForbidden();

        // Client cannot submit a proposal.
        $this->actingAs($clientA)->postJson("/api/jobs/{$job->id}/proposals", [
            'price_halalas' => 50000,
            'delivery_days' => 5,
            'cover_letter' => 'Clients cannot apply to jobs.',
        ])->assertForbidden();

        // Client B cannot view Client A's proposals or accept them.
        $this->actingAs($clientB)->getJson("/api/jobs/{$job->id}/proposals")->assertForbidden();
        $this->actingAs($clientB)->postJson("/api/proposals/{$proposal->id}/accept", [
            'milestones' => [['title' => 'M1', 'amount_halalas' => 50000]],
        ])->assertForbidden();

        $contract = Contract::factory()->create([
            'job_posting_id' => $job->id,
            'proposal_id' => $proposal->id,
            'client_id' => $clientA->id,
            'freelancer_id' => $freelancer->id,
            'total_halalas' => 50000,
        ]);

        $milestone = Milestone::factory()->create([
            'contract_id' => $contract->id,
            'amount_halalas' => 50000,
            'status' => MilestoneStatus::Submitted,
        ]);

        // Client B cannot read Client A's contract or act on its milestone.
        $this->actingAs($clientB)->getJson("/api/contracts/{$contract->id}")->assertForbidden();
        $this->actingAs($clientB)->postJson("/api/milestones/{$milestone->id}/approve")->assertForbidden();
        $this->actingAs($clientB)->postJson("/api/milestones/{$milestone->id}/dispute", ['reason' => 'Not my contract'])->assertForbidden();

        // Freelancer cannot approve their own milestone or request changes on it.
        $this->actingAs($freelancer)->postJson("/api/milestones/{$milestone->id}/approve")->assertForbidden();
        $this->actingAs($freelancer)->postJson("/api/milestones/{$milestone->id}/request-changes", ['reason' => 'Nope'])->assertForbidden();

        // Client cannot submit a deliverable.
        $this->actingAs($clientA)->postJson("/api/milestones/{$milestone->id}/submit", ['deliverable_notes' => 'Client submit'])->assertForbidden();

        // Non-admins cannot list or resolve disputes.
        $dispute = Dispute::factory()->create([
            'milestone_id' => $milestone->id,
            'opened_by' => $clientA->id,
        ]);

        $this->actingAs($clientA)->getJson('/api/disputes')->assertForbidden();
        $this->actingAs($clientA)->postJson("/api/disputes/{$dispute->id}/resolve", ['resolution' => 'refund'])->assertForbidden();
        $this->actingAs($freelancer)->postJson("/api/disputes/{$dispute->id}/resolve", ['resolution' => 'release'])->assertForbidden();
        $this->actingAs($admin)->getJson('/api/disputes')->assertOk();
    }
}
