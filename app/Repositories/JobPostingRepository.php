<?php

namespace App\Repositories;

use App\Enums\JobPostingStatus;
use App\Models\JobPosting;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class JobPostingRepository
{
    public function paginateOpen(int $perPage = 15): LengthAwarePaginator
    {
        return JobPosting::query()
            ->with('client')
            ->where('status', JobPostingStatus::Open)
            ->latest('id')
            ->paginate($perPage);
    }

    public function findWithRelations(int $id): ?JobPosting
    {
        return JobPosting::query()
            ->with(['client', 'proposals.freelancer'])
            ->find($id);
    }

    public function findForUpdate(int $id): JobPosting
    {
        return JobPosting::query()
            ->whereKey($id)
            ->lockForUpdate()
            ->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): JobPosting
    {
        return JobPosting::query()->create($attributes);
    }

    public function markClosed(JobPosting $job): JobPosting
    {
        $job->update(['status' => JobPostingStatus::Closed]);

        return $job;
    }
}
