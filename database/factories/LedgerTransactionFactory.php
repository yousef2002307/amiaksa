<?php

namespace Database\Factories;

use App\Models\LedgerTransaction;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<LedgerTransaction>
 */
class LedgerTransactionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reference_type' => 'milestone',
            'reference_id' => 1,
            'description' => fake()->sentence(5),
            'idempotency_key' => 'txn_'.Str::lower(Str::random(16)),
            'created_at' => now(),
        ];
    }
}
