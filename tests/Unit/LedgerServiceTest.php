<?php

namespace Tests\Unit;

use App\Exceptions\LedgerImbalanceException;
use App\Models\User;
use App\Repositories\LedgerRepository;
use App\Services\LedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use LogicException;
use Tests\TestCase;

class LedgerServiceTest extends TestCase
{
    use RefreshDatabase;

    private LedgerService $ledgerService;

    private LedgerRepository $ledgerRepository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ledgerService = app(LedgerService::class);
        $this->ledgerRepository = app(LedgerRepository::class);
    }

    public function test_rejects_unbalanced_ledger_transactions(): void
    {
        $client = User::factory()->client()->create();
        $clientWallet = $this->ledgerService->clientWalletAccount($client->id);
        $escrow = $this->ledgerService->escrowAccount();

        $this->expectException(LedgerImbalanceException::class);

        $this->ledgerService->recordTransaction(
            'milestone',
            1,
            'Imbalanced transaction',
            [
                ['account' => $clientWallet, 'amount_halalas' => -1000],
                ['account' => $escrow, 'amount_halalas' => 999],
            ],
        );
    }

    public function test_ledger_entries_and_transactions_are_immutable(): void
    {
        $client = User::factory()->client()->create();
        $result = $this->ledgerService->fundMilestoneEscrow($client->id, 1, 50000, 'pay_immutable_test');
        $transaction = $result['escrow_lock'];
        $entry = $transaction->entries->first();

        try {
            $entry->update(['amount_halalas' => 999999]);
            $this->fail('Expected updating LedgerEntry to throw LogicException.');
        } catch (LogicException) {
            $this->addToAssertionCount(1);
        }

        try {
            $transaction->delete();
            $this->fail('Expected deleting LedgerTransaction to throw LogicException.');
        } catch (LogicException) {
            $this->addToAssertionCount(1);
        }
    }

    public function test_half_up_rounding_and_zero_sum_invariant_on_release_and_split(): void
    {
        $client = User::factory()->client()->create();
        $freelancer = User::factory()->freelancer()->create();

        // 105 halalas -> 10% fee half-up = 11 halalas, freelancer = 94 halalas (11 + 94 = 105)
        $this->ledgerService->fundMilestoneEscrow($client->id, 1, 105, 'pay_round_1');
        $release = $this->ledgerService->releaseMilestoneEscrow($freelancer->id, 1, 105, 'rel_round_1');

        $this->assertSame(11, $release['platform_fee_halalas']);
        $this->assertSame(94, $release['freelancer_payout_halalas']);

        // 101 halalas split 33% client / 67% freelancer -> client = 33, freelancer = 68 (33 + 68 = 101)
        $this->ledgerService->fundMilestoneEscrow($client->id, 2, 101, 'pay_round_2');
        $split = $this->ledgerService->splitMilestoneEscrow($client->id, $freelancer->id, 2, 101, 33, 'split_round_2');

        $this->assertSame(33, $split['client_refund_halalas']);
        $this->assertSame(68, $split['freelancer_payout_halalas']);

        // Global ledger invariant: sum of all entries equals 0.
        $this->assertSame(0, $this->ledgerRepository->getGlobalNetSumHalalas());

        // Per-transaction invariant: every transaction sums to 0.
        $nonZeroTx = DB::table('ledger_entries')
            ->select('ledger_transaction_id', DB::raw('SUM(amount_halalas) as total'))
            ->groupBy('ledger_transaction_id')
            ->havingRaw('SUM(amount_halalas) != 0')
            ->count();

        $this->assertSame(0, $nonZeroTx);

        // Derived balances match expected amounts.
        $freelancerBalance = $this->ledgerRepository->getAccountBalanceHalalas(
            $this->ledgerService->freelancerWalletAccount($freelancer->id)->id,
        );
        $clientBalance = $this->ledgerRepository->getAccountBalanceHalalas(
            $this->ledgerService->clientWalletAccount($client->id)->id,
        );
        $revenueBalance = $this->ledgerRepository->getAccountBalanceHalalas(
            $this->ledgerService->platformRevenueAccount()->id,
        );
        $escrowBalance = $this->ledgerRepository->getAccountBalanceHalalas(
            $this->ledgerService->escrowAccount()->id,
        );

        $this->assertSame(94 + 68, $freelancerBalance);
        $this->assertSame(33, $clientBalance);
        $this->assertSame(11, $revenueBalance);
        $this->assertSame(0, $escrowBalance);
    }
}
