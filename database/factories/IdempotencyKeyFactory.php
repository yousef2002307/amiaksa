<?php

namespace Database\Factories;

use App\Models\IdempotencyKey;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<IdempotencyKey>
 */
class IdempotencyKeyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'idempotency_key' => Str::uuid()->toString(),
            'actor_key' => 'user:1',
            'route' => 'api/milestones/1/fund',
            'request_hash' => hash('sha256', '{}'),
            'response_status' => 200,
            'response_body' => json_encode(['status' => 'ok']),
            'expires_at' => now()->addDay(),
            'created_at' => now(),
        ];
    }
}
