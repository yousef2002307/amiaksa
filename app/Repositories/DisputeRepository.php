<?php

namespace App\Repositories;

use App\Models\Dispute;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class DisputeRepository
{
    public function paginateAll(int $perPage = 15): LengthAwarePaginator
    {
        return Dispute::query()
            ->with(['milestone.contract', 'opener', 'resolver'])
            ->latest('id')
            ->paginate($perPage);
    }

    public function findForUpdate(int $id): Dispute
    {
        return Dispute::query()
            ->whereKey($id)
            ->lockForUpdate()
            ->firstOrFail();
    }

    public function findWithRelations(int $id): ?Dispute
    {
        return Dispute::query()
            ->with(['milestone.contract', 'opener', 'resolver'])
            ->find($id);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Dispute
    {
        return Dispute::query()->create($attributes);
    }
}
