<?php

namespace App\Services;

use App\Enums\ContractStatus;
use App\Enums\MilestoneStatus;
use App\Enums\PaymentIntentStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Dispute;
use App\Models\Milestone;
use App\Models\MilestoneAudit;
use App\Models\PaymentIntent;
use App\Models\User;
use App\Repositories\ContractRepository;
use App\Repositories\DisputeRepository;
use App\Repositories\MilestoneAuditRepository;
use App\Repositories\MilestoneRepository;
use App\Repositories\PaymentIntentRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class MilestoneService
{
    public function __construct(
        private readonly MilestoneRepository $milestoneRepository,
        private readonly ContractRepository $contractRepository,
        private readonly PaymentIntentRepository $paymentIntentRepository,
        private readonly MilestoneAuditRepository $auditRepository,
        private readonly DisputeRepository $disputeRepository,
        private readonly MilestoneStateMachine $stateMachine,
        private readonly FakePaymentGatewayService $paymentGateway,
        private readonly LedgerService $ledgerService,
    ) {}

    /**
     * @return array{milestone: Milestone, payment_intent: PaymentIntent}
     */
    public function initiateFunding(Milestone $milestone, User $client): array
    {
        return DB::transaction(function () use ($milestone, $client): array {
            $lockedMilestone = $this->milestoneRepository->findForUpdate($milestone->id);

            $this->stateMachine->transition(
                $lockedMilestone,
                MilestoneStatus::Funding,
                $client,
                $client->role->value,
                'Client initiated milestone escrow funding',
            );

            $paymentIntent = $this->paymentGateway->initiatePayment($lockedMilestone);

            return [
                'milestone' => $lockedMilestone->fresh(['contract', 'paymentIntents']),
                'payment_intent' => $paymentIntent,
            ];
        }, 3);
    }

    /**
     * @param  array<string, mixed>  $rawPayload
     * @return array{status: string, idempotent_replay: bool, milestone_id: int, payment_reference: string}
     */
    public function handlePaymentWebhook(string $paymentReference, string $outcome, array $rawPayload): array
    {
        return DB::transaction(function () use ($paymentReference, $outcome, $rawPayload): array {
            $intent = $this->paymentIntentRepository->findByReferenceForUpdate($paymentReference);

            if ($intent === null) {
                throw new BusinessRuleException('Unknown payment reference.', 404, 'payment_intent_not_found');
            }

            if ($intent->status !== PaymentIntentStatus::Pending) {
                return [
                    'status' => $intent->status->value,
                    'idempotent_replay' => true,
                    'milestone_id' => $intent->milestone_id,
                    'payment_reference' => $intent->payment_reference,
                ];
            }

            $lockedMilestone = $this->milestoneRepository->findForUpdate($intent->milestone_id);

            // Guard against late or out-of-order webhooks if the milestone has already moved past funding.
            if ($lockedMilestone->status !== MilestoneStatus::Funding) {
                $intent->update([
                    'status' => $outcome === 'succeeded' ? PaymentIntentStatus::Succeeded : PaymentIntentStatus::Failed,
                    'gateway_response' => $rawPayload,
                    'confirmed_at' => now(),
                ]);

                return [
                    'status' => 'ignored_out_of_order',
                    'idempotent_replay' => true,
                    'milestone_id' => $lockedMilestone->id,
                    'payment_reference' => $intent->payment_reference,
                ];
            }

            $contract = $this->contractRepository->findForUpdate($lockedMilestone->contract_id);

            if ($outcome === 'succeeded') {
                $intent->update([
                    'status' => PaymentIntentStatus::Succeeded,
                    'gateway_response' => $rawPayload,
                    'confirmed_at' => now(),
                ]);

                $this->ledgerService->fundMilestoneEscrow(
                    $contract->client_id,
                    $lockedMilestone->id,
                    $lockedMilestone->amount_halalas,
                    $intent->payment_reference,
                );

                $this->stateMachine->transition(
                    $lockedMilestone,
                    MilestoneStatus::Funded,
                    null,
                    'gateway_webhook',
                    "Payment confirmed ({$intent->payment_reference})",
                    ['payment_reference' => $intent->payment_reference],
                );

                return [
                    'status' => 'funded',
                    'idempotent_replay' => false,
                    'milestone_id' => $lockedMilestone->id,
                    'payment_reference' => $intent->payment_reference,
                ];
            }

            $intent->update([
                'status' => PaymentIntentStatus::Failed,
                'gateway_response' => $rawPayload,
                'confirmed_at' => now(),
            ]);

            $this->stateMachine->transition(
                $lockedMilestone,
                MilestoneStatus::Pending,
                null,
                'gateway_webhook',
                "Payment failed ({$intent->payment_reference}); reverted to pending for retry",
                ['payment_reference' => $intent->payment_reference],
            );

            return [
                'status' => 'failed',
                'idempotent_replay' => false,
                'milestone_id' => $lockedMilestone->id,
                'payment_reference' => $intent->payment_reference,
            ];
        }, 3);
    }

    public function submitDeliverable(Milestone $milestone, User $freelancer, string $notes): Milestone
    {
        return DB::transaction(function () use ($milestone, $freelancer, $notes): Milestone {
            $lockedMilestone = $this->milestoneRepository->findForUpdate($milestone->id);

            return $this->stateMachine->transition(
                $lockedMilestone,
                MilestoneStatus::Submitted,
                $freelancer,
                $freelancer->role->value,
                'Freelancer submitted milestone deliverable',
                ['deliverable_notes' => $notes],
                [
                    'deliverable_notes' => $notes,
                    'submitted_at' => now(),
                ],
            )->fresh(['contract']);
        }, 3);
    }

    public function requestChanges(Milestone $milestone, User $client, string $reason): Milestone
    {
        return DB::transaction(function () use ($milestone, $client, $reason): Milestone {
            $lockedMilestone = $this->milestoneRepository->findForUpdate($milestone->id);

            return $this->stateMachine->transition(
                $lockedMilestone,
                MilestoneStatus::Funded,
                $client,
                $client->role->value,
                $reason,
            )->fresh(['contract']);
        }, 3);
    }

    /**
     * @return array{milestone: Milestone, freelancer_payout_halalas: int, platform_fee_halalas: int}
     */
    public function approveAndRelease(Milestone $milestone, User $client): array
    {
        return DB::transaction(function () use ($milestone, $client): array {
            $lockedMilestone = $this->milestoneRepository->findForUpdate($milestone->id);
            $contract = $this->contractRepository->findForUpdate($lockedMilestone->contract_id);

            $approvedAt = now();
            $this->stateMachine->transition(
                $lockedMilestone,
                MilestoneStatus::Approved,
                $client,
                $client->role->value,
                'Client approved milestone deliverable',
                null,
                ['approved_at' => $approvedAt],
            );

            $release = $this->ledgerService->releaseMilestoneEscrow(
                $contract->freelancer_id,
                $lockedMilestone->id,
                $lockedMilestone->amount_halalas,
                "release:milestone:{$lockedMilestone->id}",
            );

            $releasedAt = now();
            $this->stateMachine->transition(
                $lockedMilestone,
                MilestoneStatus::Released,
                $client,
                $client->role->value,
                'Escrow released to freelancer minus 10% platform fee',
                [
                    'freelancer_payout_halalas' => $release['freelancer_payout_halalas'],
                    'platform_fee_halalas' => $release['platform_fee_halalas'],
                    'ledger_transaction_id' => $release['transaction']->id,
                ],
                ['released_at' => $releasedAt],
            );

            if (! $this->milestoneRepository->hasIncompleteMilestones($contract->id)) {
                $this->contractRepository->updateStatus($contract, ContractStatus::Completed);
            }

            return [
                'milestone' => $lockedMilestone->fresh(['contract']),
                'freelancer_payout_halalas' => $release['freelancer_payout_halalas'],
                'platform_fee_halalas' => $release['platform_fee_halalas'],
            ];
        }, 3);
    }

    public function openDispute(Milestone $milestone, User $actor, string $reason): Dispute
    {
        return DB::transaction(function () use ($milestone, $actor, $reason): Dispute {
            $lockedMilestone = $this->milestoneRepository->findForUpdate($milestone->id);

            $this->stateMachine->transition(
                $lockedMilestone,
                MilestoneStatus::Disputed,
                $actor,
                $actor->role->value,
                $reason,
            );

            return $this->disputeRepository->create([
                'milestone_id' => $lockedMilestone->id,
                'opened_by' => $actor->id,
                'reason' => $reason,
            ])->load(['milestone', 'opener']);
        }, 3);
    }

    /**
     * @return Collection<int, MilestoneAudit>
     */
    public function getAudits(Milestone $milestone): Collection
    {
        return $this->auditRepository->listByMilestone($milestone->id);
    }
}
