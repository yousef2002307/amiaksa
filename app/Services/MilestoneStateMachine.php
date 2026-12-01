<?php

namespace App\Services;

use App\Enums\MilestoneStatus;
use App\Exceptions\InvalidStateTransitionException;
use App\Models\Milestone;
use App\Models\User;
use App\Repositories\MilestoneAuditRepository;

class MilestoneStateMachine
{
    /**
     * @var array<string, list<MilestoneStatus>>
     */
    private const ALLOWED_TRANSITIONS = [
        MilestoneStatus::Pending->value => [
            MilestoneStatus::Funding,
        ],
        MilestoneStatus::Funding->value => [
            MilestoneStatus::Funded,
            MilestoneStatus::Pending,
        ],
        MilestoneStatus::Funded->value => [
            MilestoneStatus::Submitted,
            MilestoneStatus::Disputed,
        ],
        MilestoneStatus::Submitted->value => [
            MilestoneStatus::Funded,
            MilestoneStatus::Approved,
            MilestoneStatus::Disputed,
        ],
        MilestoneStatus::Approved->value => [
            MilestoneStatus::Released,
        ],
        MilestoneStatus::Disputed->value => [
            MilestoneStatus::Released,
            MilestoneStatus::Refunded,
            MilestoneStatus::Split,
        ],
        MilestoneStatus::Released->value => [],
        MilestoneStatus::Refunded->value => [],
        MilestoneStatus::Split->value => [],
    ];

    public function __construct(
        private readonly MilestoneAuditRepository $auditRepository,
    ) {}

    public function canTransition(MilestoneStatus $from, MilestoneStatus $to): bool
    {
        $allowed = self::ALLOWED_TRANSITIONS[$from->value] ?? [];

        return in_array($to, $allowed, true);
    }

    /**
     * @return array<string, list<string>>
     */
    public static function transitionMap(): array
    {
        $map = [];
        foreach (self::ALLOWED_TRANSITIONS as $from => $targets) {
            $map[$from] = array_map(
                fn (MilestoneStatus $status): string => $status->value,
                $targets,
            );
        }

        return $map;
    }

    /**
     * @param  array<string, mixed>|null  $metadata
     * @param  array<string, mixed>  $extraAttributes
     */
    public function transition(
        Milestone $milestone,
        MilestoneStatus $toStatus,
        ?User $actor,
        string $actorRole,
        ?string $reason = null,
        ?array $metadata = null,
        array $extraAttributes = [],
    ): Milestone {
        $fromStatus = $milestone->status;

        if (! $this->canTransition($fromStatus, $toStatus)) {
            throw new InvalidStateTransitionException(
                "Cannot transition milestone #{$milestone->id} from '{$fromStatus->value}' to '{$toStatus->value}'."
            );
        }

        $milestone->update(array_merge($extraAttributes, [
            'status' => $toStatus,
        ]));

        $this->auditRepository->create([
            'milestone_id' => $milestone->id,
            'actor_id' => $actor?->id,
            'actor_role' => $actorRole,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'reason' => $reason,
            'metadata' => $metadata,
            'created_at' => now(),
        ]);

        return $milestone;
    }

    public function recordInitialAudit(Milestone $milestone, User $actor, string $reason): void
    {
        $this->auditRepository->create([
            'milestone_id' => $milestone->id,
            'actor_id' => $actor->id,
            'actor_role' => $actor->role->value,
            'from_status' => null,
            'to_status' => $milestone->status,
            'reason' => $reason,
            'metadata' => null,
            'created_at' => now(),
        ]);
    }
}
