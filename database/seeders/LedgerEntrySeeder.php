<?php

namespace Database\Seeders;

use App\Models\LedgerEntry;
use App\Models\LedgerTransaction;
use App\Services\LedgerService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LedgerEntrySeeder extends Seeder
{
    public function run(): void
    {
        // Entries for seeded escrow funding are created atomically via LedgerTransactionSeeder.
        // Verify seeded ledger invariant (sum of all entries must equal zero).
        $sum = (int) LedgerEntry::query()->sum('amount_halalas');

        if ($sum !== 0) {
            throw new \RuntimeException("Seeded ledger entries are imbalanced (sum = {$sum}).");
        }

        if (LedgerTransaction::query()->count() === 0) {
            /** @var LedgerService $ledger */
            $ledger = app(LedgerService::class);
            DB::transaction(fn () => $ledger->escrowAccount());
        }
    }
}
