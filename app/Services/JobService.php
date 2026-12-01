<?php

namespace App\Services;

use App\Enums\JobPostingStatus;
use App\Models\JobPosting;
use App\Models\User;
use App\Repositories\JobPostingRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class JobService
{
    public function __construct(
        private readonly JobPostingRepository $jobRepository,
    ) {}

    public function listOpenJobs(int $perPage = 15): LengthAwarePaginator
    {
        return $this->jobRepository->paginateOpen($perPage);
    }

    /**
     * @param  array{title: string, description: string, budget_halalas: int}  $data
     */
    public function createJob(User $client, array $data): JobPosting
    {
        return $this->jobRepository->create([
            'client_id' => $client->id,
            'title' => $data['title'],
            'description' => $data['description'],
            'budget_halalas' => $data['budget_halalas'],
            'status' => JobPostingStatus::Open,
        ])->load('client');
    }

    public function getJob(JobPosting $job): JobPosting
    {
        return $job->load(['client', 'proposals.freelancer']);
    }
}
