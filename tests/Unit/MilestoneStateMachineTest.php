<?php

namespace Tests\Unit;

use App\Enums\MilestoneStatus;
use App\Enums\UserRole;
use App\Exceptions\InvalidStateTransitionException;
use App\Models\Milestone;
use App\Models\User;
use App\Services\MilestoneStateMachine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MilestoneStateMachineTest extends TestCase
{
    use RefreshDatabase;

    private MilestoneStateMachine $stateMachine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->stateMachine = app(MilestoneStateMachine::class);
    }

    public function test_allowed_happy_path_transitions_record_audits(): void
    {
        $client = User::factory()->client()->create();
        $freelancer = User::factory()->freelancer()->create();
        $milestone = Milestone::factory()->create(['status' => MilestoneStatus::Pending]);

        $this->stateMachine->transition($milestone, MilestoneStatus::Funding, $client, UserRole::Client->value, 'Fund');
        $this->assertSame(MilestoneStatus::Funding, $milestone->fresh()->status);

        $this->stateMachine->transition($milestone, MilestoneStatus::Funded, null, 'gateway_webhook', 'Confirmed');
        $this->assertSame(MilestoneStatus::Funded, $milestone->fresh()->status);

        $this->stateMachine->transition($milestone, MilestoneStatus::Submitted, $freelancer, UserRole::Freelancer->value, 'Delivered');
        $this->assertSame(MilestoneStatus::Submitted, $milestone->fresh()->status);

        // Request changes loops submitted back to funded.
        $this->stateMachine->transition($milestone, MilestoneStatus::Funded, $client, UserRole::Client->value, 'Needs tweaks');
        $this->assertSame(MilestoneStatus::Funded, $milestone->fresh()->status);

        $this->stateMachine->transition($milestone, MilestoneStatus::Submitted, $freelancer, UserRole::Freelancer->value, 'Resubmitted');
        $this->stateMachine->transition($milestone, MilestoneStatus::Approved, $client, UserRole::Client->value, 'Approved');
        $this->stateMachine->transition($milestone, MilestoneStatus::Released, $client, UserRole::Client->value, 'Released');

        $this->assertSame(MilestoneStatus::Released, $milestone->fresh()->status);
        $this->assertDatabaseCount('milestone_audits', 7);
    }

    public function test_illegal_transitions_are_rejected(): void
    {
        $client = User::factory()->client()->create();

        $cases = [
            [MilestoneStatus::Pending, MilestoneStatus::Funded],
            [MilestoneStatus::Pending, MilestoneStatus::Released],
            [MilestoneStatus::Funded, MilestoneStatus::Approved],
            [MilestoneStatus::Funded, MilestoneStatus::Released],
            [MilestoneStatus::Submitted, MilestoneStatus::Pending],
            [MilestoneStatus::Released, MilestoneStatus::Refunded],
            [MilestoneStatus::Refunded, MilestoneStatus::Released],
            [MilestoneStatus::Split, MilestoneStatus::Funded],
        ];

        foreach ($cases as [$from, $to]) {
            $milestone = Milestone::factory()->create(['status' => $from]);

            try {
                $this->stateMachine->transition($milestone, $to, $client, UserRole::Client->value);
                $this->fail("Expected transition {$from->value} -> {$to->value} to fail.");
            } catch (InvalidStateTransitionException $e) {
                $this->assertSame(409, $e->statusCode);
                $this->assertSame($from, $milestone->fresh()->status);
            }
        }
    }
}
