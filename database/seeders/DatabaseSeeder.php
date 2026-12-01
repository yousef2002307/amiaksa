<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            LedgerAccountSeeder::class,
            JobPostingSeeder::class,
            ProposalSeeder::class,
            ContractSeeder::class,
            MilestoneSeeder::class,
            PaymentIntentSeeder::class,
            LedgerTransactionSeeder::class,
            LedgerEntrySeeder::class,
            MilestoneAuditSeeder::class,
            DisputeSeeder::class,
            IdempotencyKeySeeder::class,
        ]);
    }
}
