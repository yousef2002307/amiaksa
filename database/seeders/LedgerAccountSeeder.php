<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\LedgerService;
use Illuminate\Database\Seeder;

class LedgerAccountSeeder extends Seeder
{
    public function run(): void
    {
        /** @var LedgerService $ledger */
        $ledger = app(LedgerService::class);

        $ledger->gatewayClearingAccount();
        $ledger->escrowAccount();
        $ledger->platformRevenueAccount();

        User::query()->each(function (User $user) use ($ledger): void {
            if ($user->role === UserRole::Client) {
                $ledger->clientWalletAccount($user->id);
            } elseif ($user->role === UserRole::Freelancer) {
                $ledger->freelancerWalletAccount($user->id);
            }
        });
    }
}
