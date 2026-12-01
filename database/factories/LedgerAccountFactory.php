<?php

namespace Database\Factories;

use App\Enums\LedgerAccountType;
use App\Models\LedgerAccount;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<LedgerAccount>
 */
class LedgerAccountFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $type = LedgerAccountType::ClientWallet;

        return [
            'user_id' => User::factory()->client(),
            'type' => $type,
            'account_key' => 'acct_'.Str::lower(Str::random(16)),
            'currency' => 'SAR',
        ];
    }
}
