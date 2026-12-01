<?php

namespace App\Repositories;

use App\Enums\ProposalStatus;
use App\Models\Proposal;
use Illuminate\Database\Eloquent\Collection;

class ProposalRepository
{
    public function findForUpdate(int $id): Proposal
    {
        return Proposal::query()
            ->whereKey($id)
            ->lockForUpdate()
            ->firstOrFail();
    }

    public function existsForJobAndFreelancer(int $jobPostingId, int $freelancerId): bool
    {
        return Proposal::query()
            ->where('job_posting_id', $jobPostingId)
            ->where('freelancer_id', $freelancerId)
            ->exists();
    }

    /**
     * @return Collection<int, Proposal>
     */
    public function listByJobPosting(int $jobPostingId): Collection
    {
        return Proposal::query()
            ->with('freelancer')
            ->where('job_posting_id', $jobPostingId)
            ->latest('id')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Proposal
    {
        return Proposal::query()->create($attributes);
    }

    public function acceptAndRejectOthers(Proposal $acceptedProposal): void
    {
        $acceptedProposal->update(['status' => ProposalStatus::Accepted]);

        Proposal::query()
            ->where('job_posting_id', $acceptedProposal->job_posting_id)
            ->where('id', '!=', $acceptedProposal->id)
            ->where('status', ProposalStatus::Pending)
            ->update(['status' => ProposalStatus::Rejected]);
    }
}
