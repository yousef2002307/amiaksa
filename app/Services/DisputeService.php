<?php

namespace App\Services;

use App\Enums\ContractStatus;
use App\Enums\DisputeResolution;
use App\Enums\MilestoneStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Dispute;
use App\Models\User;
use App\Repositories\ContractRepository;
use App\Repositories\DisputeRepository;
use App\Repositories\MilestoneRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class DisputeService
{
    public function __construct(
        private readonly DisputeRepository $disputeRepository,
        private readonly MilestoneRepository $milestoneRepository,
        private readonly ContractRepository $contractRepository,
        private readonly MilestoneStateMachine $stateMachine,
        private readonly LedgerService $ledgerService,
    ) {}

    public function listAll(int $perPage = 15): LengthAwarePaginator
    {
        return $this->disputeRepository->paginateAll($perPage);
    }

    public function resolve(
        Dispute $dispute,
        User $admin,
        DisputeResolution $resolution,
        ?int $clientPercent = null,
        ?int $freelancerPercent = null,
        ?string $notes = null,
    ): Dispute {
        if ($resolution === DisputeResolution::Split) {
            if ($clientPercent === null || $freelancerPercent === null || ($clientPercent + $freelancerPercent) !== 100) {
                throw new BusinessRuleException('Split resolution requires client_percent and freelancer_percent summing to 100.');
            }
        }

        return DB::transaction(function () use ($dispute, $admin, $resolution, $clientPercent, $freelancerPercent, $notes): Dispute {
            $lockedDispute = $this->disputeRepository->findForUpdate($dispute->id);

            if ($lockedDispute->resolved_at !== null) {
                throw new BusinessRuleException('Dispute has already been resolved.', 409, 'dispute_already_resolved');
            }

            $lockedMilestone = $this->milestoneRepository->findForUpdate($lockedDispute->milestone_id);
            $contract = $this->contractRepository->findForUpdate($lockedMilestone->contract_id);

            if ($resolution === DisputeResolution::Release) {
                $release = $this->ledgerService->releaseMilestoneEscrow(
                    $contract->freelancer_id,
                    $lockedMilestone->id,
                    $lockedMilestone->amount_halalas,
                    "dispute_release:milestone:{$lockedMilestone->id}",
                );

                $this->stateMachine->transition(
                    $lockedMilestone,
                    MilestoneStatus::Released,
                    $admin,
                    $admin->role->value,
                    $notes ?? 'Admin resolved dispute: full release to freelancer',
                    [
                        'dispute_id' => $lockedDispute->id,
                        'freelancer_payout_halalas' => $release['freelancer_payout_halalas'],
                        'platform_fee_halalas' => $release['platform_fee_halalas'],
                    ],
                    ['released_at' => now()],
                );
            } elseif ($resolution === DisputeResolution::Refund) {
                $tx = $this->ledgerService->refundMilestoneEscrow(
                    $contract->client_id,
                    $lockedMilestone->id,
                    $lockedMilestone->amount_halalas,
                    "dispute_refund:milestone:{$lockedMilestone->id}",
                );

                $this->stateMachine->transition(
                    $lockedMilestone,
                    MilestoneStatus::Refunded,
                    $admin,
                    $admin->role->value,
                    $notes ?? 'Admin resolved dispute: full refund to client',
                    [
                        'dispute_id' => $lockedDispute->id,
                        'ledger_transaction_id' => $tx->id,
                    ],
                );
            } else {
                $split = $this->ledgerService->splitMilestoneEscrow(
                    $contract->client_id,
                    $contract->freelancer_id,
                    $lockedMilestone->id,
                    $lockedMilestone->amount_halalas,
                    (int) $clientPercent,
                    "dispute_split:milestone:{$lockedMilestone->id}",
                );

                $this->stateMachine->transition(
                    $lockedMilestone,
                    MilestoneStatus::Split,
                    $admin,
                    $admin->role->value,
                    $notes ?? "Admin resolved dispute: {$clientPercent}% client / {$freelancerPercent}% freelancer split",
                    [
                        'dispute_id' => $lockedDispute->id,
                        'client_refund_halalas' => $split['client_refund_halalas'],
                        'freelancer_payout_halalas' => $split['freelancer_payout_halalas'],
                        'ledger_transaction_id' => $split['transaction']->id,
                    ],
                );
            }

            $lockedDispute->update([
                'resolution' => $resolution,
                'client_percent' => $resolution === DisputeResolution::Split ? $clientPercent : null,
                'freelancer_percent' => $resolution === DisputeResolution::Split ? $freelancerPercent : null,
                'resolved_by' => $admin->id,
                'resolution_notes' => $notes,
                'resolved_at' => now(),
            ]);

            if (! $this->milestoneRepository->hasIncompleteMilestones($contract->id)) {
                $this->contractRepository->updateStatus($contract, ContractStatus::Completed);
            }

            return $lockedDispute->fresh(['milestone', 'opener', 'resolver']);
        }, 3);
    }
}
