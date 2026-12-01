<?php

namespace Tests\Feature;

use App\Enums\MilestoneStatus;
use App\Models\Contract;
use App\Models\Dispute;
use App\Models\LedgerEntry;
use App\Models\Milestone;
use App\Models\User;
use App\Repositories\LedgerRepository;
use App\Services\LedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IdempotencyTest extends TestCase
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

    public function test_duplicate_and_out_of_order_webhooks_do_not_duplicate_ledger_entries(): void
    {
        $client = User::factory()->client()->create();
        $freelancer = User::factory()->freelancer()->create();
        $contract = Contract::factory()->create([
            'client_id' => $client->id,
            'freelancer_id' => $freelancer->id,
            'total_halalas' => 50000,
        ]);
        $milestone = Milestone::factory()->create([
            'contract_id' => $contract->id,
            'amount_halalas' => 50000,
            'status' => MilestoneStatus::Pending,
        ]);

        $paymentRef = $this->actingAs($client)
            ->postJson("/api/milestones/{$milestone->id}/fund")
            ->assertStatus(202)
            ->json('payment_intent.payment_reference');

        $payload = ['payment_reference' => $paymentRef, 'status' => 'succeeded'];
        $sig = $this->webhookSignature($payload);

        // Unauthorized signature rejected.
        $this->postJson('/api/webhooks/payments', $payload, ['X-Webhook-Signature' => 'bad-sig'])
            ->assertStatus(401);

        // First webhook processes payment.
        $this->postJson('/api/webhooks/payments', $payload, ['X-Webhook-Signature' => $sig])
            ->assertOk()
            ->assertJsonPath('status', 'funded')
            ->assertJsonPath('idempotent_replay', false);

        $entriesCountAfterFirst = LedgerEntry::query()->count();

        // Duplicate webhook arrival does not duplicate ledger entries.
        $this->postJson('/api/webhooks/payments', $payload, ['X-Webhook-Signature' => $sig])
            ->assertOk()
            ->assertJsonPath('idempotent_replay', true);

        // Late conflicting failure webhook is also ignored cleanly.
        $lateFail = ['payment_reference' => $paymentRef, 'status' => 'failed'];
        $this->postJson('/api/webhooks/payments', $lateFail, [
            'X-Webhook-Signature' => $this->webhookSignature($lateFail),
        ])->assertOk()->assertJsonPath('idempotent_replay', true);

        $this->assertSame($entriesCountAfterFirst, LedgerEntry::query()->count());
        $this->assertSame(MilestoneStatus::Funded, $milestone->fresh()->status);
        $this->assertSame(0, app(LedgerRepository::class)->getGlobalNetSumHalalas());
    }

    public function test_idempotency_key_replays_money_moving_endpoints_and_rejects_payload_mismatch(): void
    {
        $client = User::factory()->client()->create();
        $freelancer = User::factory()->freelancer()->create();
        $admin = User::factory()->admin()->create();

        $contract = Contract::factory()->create([
            'client_id' => $client->id,
            'freelancer_id' => $freelancer->id,
            'total_halalas' => 100000,
        ]);

        $milestone = Milestone::factory()->create([
            'contract_id' => $contract->id,
            'amount_halalas' => 100000,
            'status' => MilestoneStatus::Pending,
        ]);

        // Retry fund with same Idempotency-Key.
        $firstFund = $this->actingAs($client)
            ->withHeader('Idempotency-Key', 'idem-fund-1')
            ->postJson("/api/milestones/{$milestone->id}/fund")
            ->assertStatus(202);

        $secondFund = $this->actingAs($client)
            ->withHeader('Idempotency-Key', 'idem-fund-1')
            ->postJson("/api/milestones/{$milestone->id}/fund")
            ->assertStatus(202)
            ->assertHeader('X-Idempotent-Replay', 'true');

        $this->assertSame(
            $firstFund->json('payment_intent.payment_reference'),
            $secondFund->json('payment_intent.payment_reference'),
        );

        // Move milestone to disputed with funded escrow.
        app(LedgerService::class)->fundMilestoneEscrow($client->id, $milestone->id, 100000, 'pay_idem_dispute');
        $milestone->update(['status' => MilestoneStatus::Disputed]);
        $dispute = Dispute::factory()->create([
            'milestone_id' => $milestone->id,
            'opened_by' => $client->id,
        ]);

        $resolvePayload = ['resolution' => 'refund', 'notes' => 'Full refund'];
        $this->actingAs($admin)
            ->withHeader('Idempotency-Key', 'idem-resolve-1')
            ->postJson("/api/disputes/{$dispute->id}/resolve", $resolvePayload)
            ->assertOk()
            ->assertJsonPath('data.resolution', 'refund');

        // Replay with identical payload succeeds idempotently.
        $this->actingAs($admin)
            ->withHeader('Idempotency-Key', 'idem-resolve-1')
            ->postJson("/api/disputes/{$dispute->id}/resolve", $resolvePayload)
            ->assertOk()
            ->assertHeader('X-Idempotent-Replay', 'true');

        // Reusing same Idempotency-Key with different payload is rejected with 422.
        $this->actingAs($admin)
            ->withHeader('Idempotency-Key', 'idem-resolve-1')
            ->postJson("/api/disputes/{$dispute->id}/resolve", ['resolution' => 'release'])
            ->assertStatus(422)
            ->assertJsonPath('error', 'idempotency_conflict');

        $this->assertSame(0, app(LedgerRepository::class)->getGlobalNetSumHalalas());
    }
}
