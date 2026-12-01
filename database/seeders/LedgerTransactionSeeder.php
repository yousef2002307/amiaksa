<?php

namespace Database\Seeders;

use App\Models\Milestone;
use App\Services\LedgerService;
use Illuminate\Database\Seeder;

class LedgerTransactionSeeder extends Seeder
{
    public function run(): void
    {
        /** @var LedgerService $ledger */
        $ledger = app(LedgerService::class);

        $milestones = Milestone::query()->with('contract')->orderBy('sequence')->get();

        foreach ($milestones as $milestone) {
            $reference = "pay_seeded_milestone_{$milestone->sequence}";

            $ledger->fundMilestoneEscrow(
                $milestone->contract->client_id,
                $milestone->id,
                $milestone->amount_halalas,
                $reference,
            );
        }
    }
}
