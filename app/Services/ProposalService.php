<?php

namespace App\Services;

use App\Enums\ContractStatus;
use App\Enums\JobPostingStatus;
use App\Enums\MilestoneStatus;
use App\Enums\ProposalStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Contract;
use App\Models\JobPosting;
use App\Models\Proposal;
use App\Models\User;
use App\Repositories\ContractRepository;
use App\Repositories\JobPostingRepository;
use App\Repositories\MilestoneRepository;
use App\Repositories\ProposalRepository;
use Illuminate\Support\Facades\DB;

class ProposalService
{
    public function __construct(
        private readonly JobPostingRepository $jobRepository,
        private readonly ProposalRepository $proposalRepository,
        private readonly ContractRepository $contractRepository,
        private readonly MilestoneRepository $milestoneRepository,
        private readonly MilestoneStateMachine $stateMachine,
    ) {}

    /**
     * @param  array{price_halalas: int, delivery_days: int, cover_letter: string}  $data
     */
    public function submitProposal(JobPosting $job, User $freelancer, array $data): Proposal
    {
        if ($job->status !== JobPostingStatus::Open) {
            throw new BusinessRuleException('Cannot submit a proposal to a closed job.', 409, 'job_closed');
        }

        if ($this->proposalRepository->existsForJobAndFreelancer($job->id, $freelancer->id)) {
            throw new BusinessRuleException('You have already submitted a proposal for this job.', 409, 'duplicate_proposal');
        }

        return $this->proposalRepository->create([
            'job_posting_id' => $job->id,
            'freelancer_id' => $freelancer->id,
            'price_halalas' => $data['price_halalas'],
            'delivery_days' => $data['delivery_days'],
            'cover_letter' => $data['cover_letter'],
            'status' => ProposalStatus::Pending,
        ])->load('freelancer');
    }

    /**
     * @param  array<int, array{title: string, description?: string|null, amount_halalas: int}>  $milestonesInput
     */
    public function acceptProposal(Proposal $proposal, User $client, array $milestonesInput): Contract
    {
        $minMilestones = (int) config('marketplace.min_milestones_per_contract', 1);
        $maxMilestones = (int) config('marketplace.max_milestones_per_contract', 10);
        $count = count($milestonesInput);

        if ($count < $minMilestones || $count > $maxMilestones) {
            throw new BusinessRuleException("A contract must have between {$minMilestones} and {$maxMilestones} milestones.");
        }

        return DB::transaction(function () use ($proposal, $client, $milestonesInput): Contract {
            $lockedProposal = $this->proposalRepository->findForUpdate($proposal->id);
            $lockedJob = $this->jobRepository->findForUpdate($lockedProposal->job_posting_id);

            if ($lockedJob->status !== JobPostingStatus::Open) {
                throw new BusinessRuleException('This job is already closed.', 409, 'job_closed');
            }

            if ($lockedProposal->status !== ProposalStatus::Pending) {
                throw new BusinessRuleException('Only pending proposals can be accepted.', 409, 'proposal_not_pending');
            }

            $milestoneSum = array_sum(array_map(
                fn (array $item): int => (int) $item['amount_halalas'],
                $milestonesInput,
            ));

            if ($milestoneSum !== $lockedProposal->price_halalas) {
                throw new BusinessRuleException(
                    "Milestone amounts sum ({$milestoneSum}) must equal the accepted proposal price ({$lockedProposal->price_halalas})."
                );
            }

            $this->proposalRepository->acceptAndRejectOthers($lockedProposal);
            $this->jobRepository->markClosed($lockedJob);

            $contract = $this->contractRepository->create([
                'job_posting_id' => $lockedJob->id,
                'proposal_id' => $lockedProposal->id,
                'client_id' => $lockedJob->client_id,
                'freelancer_id' => $lockedProposal->freelancer_id,
                'total_halalas' => $lockedProposal->price_halalas,
                'status' => ContractStatus::Active,
            ]);

            foreach (array_values($milestonesInput) as $index => $item) {
                $milestone = $this->milestoneRepository->create([
                    'contract_id' => $contract->id,
                    'sequence' => $index + 1,
                    'title' => $item['title'],
                    'description' => $item['description'] ?? null,
                    'amount_halalas' => (int) $item['amount_halalas'],
                    'status' => MilestoneStatus::Pending,
                ]);

                $this->stateMachine->recordInitialAudit(
                    $milestone,
                    $client,
                    'Milestone created upon proposal acceptance',
                );
            }

            return $contract->load(['client', 'freelancer', 'milestones']);
        }, 3);
    }
}
