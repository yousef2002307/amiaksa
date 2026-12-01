<?php

namespace Tests\Feature;

use App\Models\User;
use App\Repositories\LedgerRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SeededDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_populates_all_tables_with_valid_tokens_and_zero_sum_ledger(): void
    {
        $this->seed();

        $this->assertGreaterThanOrEqual(3, User::query()->count());
        $this->assertDatabaseCount('job_postings', 2);
        $this->assertDatabaseCount('proposals', 3);
        $this->assertDatabaseCount('contracts', 1);
        $this->assertDatabaseCount('milestones', 2);
        $this->assertDatabaseCount('payment_intents', 2);
        $this->assertDatabaseCount('disputes', 1);
        $this->assertDatabaseCount('idempotency_keys', 1);

        // Verify seeded ledger invariant.
        $this->assertSame(0, app(LedgerRepository::class)->getGlobalNetSumHalalas());
        $this->assertSame(0, DB::table('ledger_entries')
            ->select('ledger_transaction_id')
            ->groupBy('ledger_transaction_id')
            ->havingRaw('SUM(amount_halalas) != 0')
            ->count());

        // Verify seeded Sanctum demo tokens work against protected API endpoints.
        $this->withHeader('Authorization', 'Bearer client-demo-token')
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.role', 'client');

        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer freelancer-demo-token')
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.role', 'freelancer');

        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer admin-demo-token')
            ->getJson('/api/wallet')
            ->assertOk()
            ->assertJsonPath('data.global_ledger_sum_halalas', 0);
    }
}
