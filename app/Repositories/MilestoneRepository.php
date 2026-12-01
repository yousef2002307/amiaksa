<?php

namespace App\Repositories;

use App\Enums\MilestoneStatus;
use App\Models\Milestone;
use Illuminate\Database\Eloquent\Collection;

class MilestoneRepository
{
    public function findForUpdate(int $id): Milestone
    {
        return Milestone::query()
            ->whereKey($id)
            ->lockForUpdate()
            ->firstOrFail();
    }

    public function findWithContract(int $id): ?Milestone
    {
        return Milestone::query()
            ->with(['contract', 'dispute', 'paymentIntents'])
            ->find($id);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Milestone
    {
        return Milestone::query()->create($attributes);
    }

    /**
     * @return Collection<int, Milestone>
     */
    public function forContract(int $contractId): Collection
    {
        return Milestone::query()
            ->where('contract_id', $contractId)
            ->orderBy('sequence')
            ->get();
    }

    public function hasIncompleteMilestones(int $contractId): bool
    {
        return Milestone::query()
            ->where('contract_id', $contractId)
            ->whereNotIn('status', [
                MilestoneStatus::Released->value,
                MilestoneStatus::Refunded->value,
                MilestoneStatus::Split->value,
            ])
            ->exists();
    }
}
