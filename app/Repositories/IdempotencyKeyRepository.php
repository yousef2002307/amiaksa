<?php

namespace App\Repositories;

use App\Models\IdempotencyKey;

class IdempotencyKeyRepository
{
    public function findActive(string $key, string $actorKey, string $route): ?IdempotencyKey
    {
        return IdempotencyKey::query()
            ->where('idempotency_key', $key)
            ->where('actor_key', $actorKey)
            ->where('route', $route)
            ->where('expires_at', '>', now())
            ->first();
    }

    public function deleteExpired(string $key, string $actorKey, string $route): void
    {
        IdempotencyKey::query()
            ->where('idempotency_key', $key)
            ->where('actor_key', $actorKey)
            ->where('route', $route)
            ->where('expires_at', '<=', now())
            ->delete();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): IdempotencyKey
    {
        return IdempotencyKey::query()->create($attributes);
    }
}
