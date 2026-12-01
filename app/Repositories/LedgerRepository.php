<?php

namespace App\Repositories;

use App\Enums\LedgerAccountType;
use App\Models\LedgerAccount;
use App\Models\LedgerEntry;
use App\Models\LedgerTransaction;

class LedgerRepository
{
    public function firstOrCreateAccount(?int $userId, LedgerAccountType $type, string $accountKey): LedgerAccount
    {
        return LedgerAccount::query()->firstOrCreate(
            ['account_key' => $accountKey],
            [
                'user_id' => $userId,
                'type' => $type,
                'currency' => 'SAR',
            ],
        );
    }

    public function findTransactionByIdempotencyKey(string $idempotencyKey): ?LedgerTransaction
    {
        return LedgerTransaction::query()
            ->with('entries')
            ->where('idempotency_key', $idempotencyKey)
            ->first();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createTransaction(array $attributes): LedgerTransaction
    {
        return LedgerTransaction::query()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createEntry(array $attributes): LedgerEntry
    {
        return LedgerEntry::query()->create($attributes);
    }

    public function getAccountBalanceHalalas(int $ledgerAccountId): int
    {
        return (int) LedgerEntry::query()
            ->where('ledger_account_id', $ledgerAccountId)
            ->sum('amount_halalas');
    }

    public function getGlobalNetSumHalalas(): int
    {
        return (int) LedgerEntry::query()->sum('amount_halalas');
    }
}
