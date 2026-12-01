<?php

namespace Tests\Feature;

use App\Enums\ContractStatus;
use App\Enums\JobPostingStatus;
use App\Enums\MilestoneStatus;
use App\Enums\ProposalStatus;
use App\Models\User;
use App\Repositories\LedgerRepository;
use App\Services\LedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MarketplaceFlowTest extends TestCase
{
    use RefreshDatabase;

    private function webhookSignature(array $payload): string
    {
        return hash_hmac(
            'sha256',
            json_encode($payload, JSON_THROW_ON_ERROR),
            (string) config('marketplace.webhook_secret'),
        );
    }

    public function test_health_endpoint_returns_connected_mysql(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('database', 'connected');
    }

    public function test_full_escrow_lifecycle_release_refund_and_split(): void
    {
        $client = User::factory()->client()->create();
        $freelancer = User::factory()->freelancer()->create();
        $otherFreelancer = User::factory()->freelancer()->create();
        $admin = User::factory()->admin()->create();

        // 1. Client posts a job (SAR 2,000 = 200,000 halalas).
        $jobRes = $this->actingAs($client)->postJson('/api/jobs', [
            'title' => 'Build Escrow Core',
            'description' => 'Double entry accounting backend in Laravel and MySQL.',
            'budget_halalas' => 200000,
        ])->assertCreated();

        $jobId = $jobRes->json('data.id');

        $this->actingAs($freelancer)->getJson('/api/jobs')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        // 2. Freelancers submit proposals; duplicate is rejected.
        $proposal1Id = $this->actingAs($freelancer)->postJson("/api/jobs/{$jobId}/proposals", [
            'price_halalas' => 200000,
            'delivery_days' => 10,
            'cover_letter' => 'I specialize in financial systems and MySQL.',
        ])->assertCreated()->json('data.id');

        $this->actingAs($freelancer)->postJson("/api/jobs/{$jobId}/proposals", [
            'price_halalas' => 190000,
            'delivery_days' => 9,
            'cover_letter' => 'Duplicate proposal should fail.',
        ])->assertStatus(409);

        $proposal2Id = $this->actingAs($otherFreelancer)->postJson("/api/jobs/{$jobId}/proposals", [
            'price_halalas' => 220000,
            'delivery_days' => 12,
            'cover_letter' => 'Second proposal from another freelancer.',
        ])->assertCreated()->json('data.id');

        // 3. Reject accepting with mismatched milestone sum.
        $this->actingAs($client)->postJson("/api/proposals/{$proposal1Id}/accept", [
            'milestones' => [
                ['title' => 'M1', 'amount_halalas' => 100000],
            ],
        ])->assertStatus(422);

        // Accept proposal 1 with 2 milestones totaling 200,000 halalas.
        $contractRes = $this->actingAs($client)->postJson("/api/proposals/{$proposal1Id}/accept", [
            'milestones' => [
                ['title' => 'Milestone 1', 'amount_halalas' => 100000],
                ['title' => 'Milestone 2', 'amount_halalas' => 100000],
            ],
        ])->assertCreated();

        $contractId = $contractRes->json('data.id');
        $milestone1Id = $contractRes->json('data.milestones.0.id');
        $milestone2Id = $contractRes->json('data.milestones.1.id');

        $this->assertDatabaseHas('job_postings', ['id' => $jobId, 'status' => JobPostingStatus::Closed->value]);
        $this->assertDatabaseHas('proposals', ['id' => $proposal1Id, 'status' => ProposalStatus::Accepted->value]);
        $this->assertDatabaseHas('proposals', ['id' => $proposal2Id, 'status' => ProposalStatus::Rejected->value]);

        // 4. Fund Milestone 1 -> webhook confirms -> submit -> request changes -> resubmit -> approve (10% fee).
        $fundRes = $this->actingAs($client)
            ->postJson("/api/milestones/{$milestone1Id}/fund", [], [
                'Idempotency-Key' => 'fund-m1-key',
            ])
            ->assertStatus(202);

        $ref1 = $fundRes->json('payment_intent.payment_reference');
        $this->assertDatabaseHas('milestones', ['id' => $milestone1Id, 'status' => MilestoneStatus::Funding->value]);

        $webhookPayload1 = ['payment_reference' => $ref1, 'status' => 'succeeded'];
        $this->postJson('/api/webhooks/payments', $webhookPayload1, [
            'X-Webhook-Signature' => $this->webhookSignature($webhookPayload1),
        ])->assertOk()->assertJsonPath('status', 'funded');

        $this->actingAs($freelancer)->postJson("/api/milestones/{$milestone1Id}/submit", [
            'deliverable_notes' => 'Initial implementation pushed.',
        ])->assertOk()->assertJsonPath('data.status', MilestoneStatus::Submitted->value);

        $this->actingAs($client)->postJson("/api/milestones/{$milestone1Id}/request-changes", [
            'reason' => 'Please add edge case coverage.',
        ])->assertOk()->assertJsonPath('data.status', MilestoneStatus::Funded->value);

        $this->actingAs($freelancer)->postJson("/api/milestones/{$milestone1Id}/submit", [
            'deliverable_notes' => 'Edge cases added and verified.',
        ])->assertOk()->assertJsonPath('data.status', MilestoneStatus::Submitted->value);

        $this->actingAs($client)
            ->postJson("/api/milestones/{$milestone1Id}/approve", [], [
                'Idempotency-Key' => 'approve-m1-key',
            ])
            ->assertOk()
            ->assertJsonPath('milestone.status', MilestoneStatus::Released->value)
            ->assertJsonPath('payout.freelancer_payout_halalas', 90000)
            ->assertJsonPath('payout.platform_fee_halalas', 10000);

        // Verify complete audit trail on Milestone 1.
        $audits = $this->actingAs($client)->getJson("/api/milestones/{$milestone1Id}/audits")
            ->assertOk()
            ->json('data');

        $this->assertSame(
            ['pending', 'funding', 'funded', 'submitted', 'funded', 'submitted', 'approved', 'released'],
            array_column($audits, 'to_status'),
        );

        // 5. Fund Milestone 2: failed webhook reverts to pending, retry succeeds, then dispute + 60/40 split.
        $failFundRef = $this->actingAs($client)
            ->postJson("/api/milestones/{$milestone2Id}/fund")
            ->assertStatus(202)
            ->json('payment_intent.payment_reference');

        $failWebhook = ['payment_reference' => $failFundRef, 'status' => 'failed'];
        $this->postJson('/api/webhooks/payments', $failWebhook, [
            'X-Webhook-Signature' => $this->webhookSignature($failWebhook),
        ])->assertOk()->assertJsonPath('status', 'failed');

        $this->assertDatabaseHas('milestones', ['id' => $milestone2Id, 'status' => MilestoneStatus::Pending->value]);

        $retryFundRef = $this->actingAs($client)
            ->postJson("/api/milestones/{$milestone2Id}/fund")
            ->assertStatus(202)
            ->json('payment_intent.payment_reference');

        $this->assertNotSame($failFundRef, $retryFundRef);

        $okWebhook = ['payment_reference' => $retryFundRef, 'status' => 'succeeded'];
        $this->postJson('/api/webhooks/payments', $okWebhook, [
            'X-Webhook-Signature' => $this->webhookSignature($okWebhook),
        ])->assertOk()->assertJsonPath('status', 'funded');

        $disputeId = $this->actingAs($client)->postJson("/api/milestones/{$milestone2Id}/dispute", [
            'reason' => 'Scope disagreement on second milestone.',
        ])->assertCreated()->json('data.id');

        $this->actingAs($admin)->postJson("/api/disputes/{$disputeId}/resolve", [
            'resolution' => 'split',
            'client_percent' => 60,
            'freelancer_percent' => 40,
            'notes' => 'Fair 60/40 split based on partial progress.',
        ])->assertOk()->assertJsonPath('data.resolution', 'split');

        $this->assertDatabaseHas('milestones', ['id' => $milestone2Id, 'status' => MilestoneStatus::Split->value]);
        $this->assertDatabaseHas('contracts', ['id' => $contractId, 'status' => ContractStatus::Completed->value]);

        // 6. Verify ledger invariant and final derived balances.
        $ledgerRepo = app(LedgerRepository::class);
        $ledgerService = app(LedgerService::class);

        $this->assertSame(0, $ledgerRepo->getGlobalNetSumHalalas());
        $this->assertSame(0, DB::table('ledger_entries')
            ->select('ledger_transaction_id')
            ->groupBy('ledger_transaction_id')
            ->havingRaw('SUM(amount_halalas) != 0')
            ->count());

        // Freelancer got 90,000 (M1) + 40,000 (M2 split) = 130,000 halalas.
        $this->assertSame(
            130000,
            $ledgerRepo->getAccountBalanceHalalas($ledgerService->freelancerWalletAccount($freelancer->id)->id),
        );
        // Client got 60,000 (M2 split refund) net in client wallet.
        $this->assertSame(
            60000,
            $ledgerRepo->getAccountBalanceHalalas($ledgerService->clientWalletAccount($client->id)->id),
        );
        // Platform revenue got 10,000 (M1 10% fee).
        $this->assertSame(
            10000,
            $ledgerRepo->getAccountBalanceHalalas($ledgerService->platformRevenueAccount()->id),
        );
        // Escrow is completely drained to 0.
        $this->assertSame(
            0,
            $ledgerRepo->getAccountBalanceHalalas($ledgerService->escrowAccount()->id),
        );
    }

    public function test_contract_milestone_count_bounds_and_admin_dispute_full_release(): void
    {
        $client = User::factory()->client()->create();
        $freelancer = User::factory()->freelancer()->create();
        $admin = User::factory()->admin()->create();

        $jobId = $this->actingAs($client)->postJson('/api/jobs', [
            'title' => 'Bounds & Release Test Job',
            'description' => 'Verify 1 to 10 milestones rule and dispute full release.',
            'budget_halalas' => 110000,
        ])->assertCreated()->json('data.id');

        $proposalId = $this->actingAs($freelancer)->postJson("/api/jobs/{$jobId}/proposals", [
            'price_halalas' => 110000,
            'delivery_days' => 7,
            'cover_letter' => 'Ready to start.',
        ])->assertCreated()->json('data.id');

        // 0 milestones rejected.
        $this->actingAs($client)->postJson("/api/proposals/{$proposalId}/accept", [
            'milestones' => [],
        ])->assertStatus(422);

        // 11 milestones rejected.
        $elevenMilestones = array_fill(0, 11, ['title' => 'Part', 'amount_halalas' => 10000]);
        $this->actingAs($client)->postJson("/api/proposals/{$proposalId}/accept", [
            'milestones' => $elevenMilestones,
        ])->assertStatus(422);

        // Valid 1-milestone contract.
        $milestoneId = $this->actingAs($client)->postJson("/api/proposals/{$proposalId}/accept", [
            'milestones' => [
                ['title' => 'Single Milestone', 'amount_halalas' => 110000],
            ],
        ])->assertCreated()->json('data.milestones.0.id');

        $payRef = $this->actingAs($client)
            ->postJson("/api/milestones/{$milestoneId}/fund")
            ->assertStatus(202)
            ->json('payment_intent.payment_reference');

        $webhook = ['payment_reference' => $payRef, 'status' => 'succeeded'];
        $this->postJson('/api/webhooks/payments', $webhook, [
            'X-Webhook-Signature' => $this->webhookSignature($webhook),
        ])->assertOk();

        $this->actingAs($freelancer)->postJson("/api/milestones/{$milestoneId}/submit", [
            'deliverable_notes' => 'Completed deliverable.',
        ])->assertOk();

        $disputeId = $this->actingAs($client)->postJson("/api/milestones/{$milestoneId}/dispute", [
            'reason' => 'Testing admin full release resolution.',
        ])->assertCreated()->json('data.id');

        $this->actingAs($admin)->postJson("/api/disputes/{$disputeId}/resolve", [
            'resolution' => 'release',
            'notes' => 'Deliverable meets all requirements.',
        ])->assertOk()->assertJsonPath('data.resolution', 'release');

        $this->assertDatabaseHas('milestones', ['id' => $milestoneId, 'status' => MilestoneStatus::Released->value]);

        $ledgerRepo = app(LedgerRepository::class);
        $ledgerService = app(LedgerService::class);

        $this->assertSame(
            99000,
            $ledgerRepo->getAccountBalanceHalalas($ledgerService->freelancerWalletAccount($freelancer->id)->id),
        );
        $this->assertSame(
            11000,
            $ledgerRepo->getAccountBalanceHalalas($ledgerService->platformRevenueAccount()->id),
        );
        $this->assertSame(0, $ledgerRepo->getGlobalNetSumHalalas());
    }
}
