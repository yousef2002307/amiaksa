<?php

namespace App\Repositories;

use App\Models\MilestoneAudit;
use Illuminate\Database\Eloquent\Collection;

class MilestoneAuditRepository
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): MilestoneAudit
    {
        return MilestoneAudit::query()->create($attributes);
    }

    /**
     * @return Collection<int, MilestoneAudit>
     */
    public function listByMilestone(int $milestoneId): Collection
    {
        return MilestoneAudit::query()
            ->with('actor')
            ->where('milestone_id', $milestoneId)
            ->orderBy('id')
            ->get();
    }
}
