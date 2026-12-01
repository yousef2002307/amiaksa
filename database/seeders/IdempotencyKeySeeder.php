<?php

namespace Database\Seeders;

use App\Models\IdempotencyKey;
use App\Models\User;
use Illuminate\Database\Seeder;

class IdempotencyKeySeeder extends Seeder
{
    public function run(): void
    {
        $client = User::query()->where('email', 'client@amiaksa.test')->firstOrFail();

        IdempotencyKey::query()->firstOrCreate(
            [
                'idempotency_key' => 'seed-fund-milestone-1',
                'actor_key' => "user:{$client->id}",
                'route' => 'POST:api/milestones/1/fund',
            ],
            [
                'request_hash' => hash('sha256', ''),
                'response_status' => 202,
                'response_body' => json_encode(['seeded' => true]),
                'expires_at' => now()->addDay(),
                'created_at' => now(),
            ],
        );
    }
}
