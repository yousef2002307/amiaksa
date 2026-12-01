<?php

namespace App\Models;

use App\Enums\MilestoneStatus;
use Database\Factories\MilestoneAuditFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable(['milestone_id', 'actor_id', 'actor_role', 'from_status', 'to_status', 'reason', 'metadata', 'created_at'])]
class MilestoneAudit extends Model
{
    /** @use HasFactory<MilestoneAuditFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Milestone audit records are immutable and cannot be updated.');
        });

        static::deleting(function (): void {
            throw new LogicException('Milestone audit records are immutable and cannot be deleted.');
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'from_status' => MilestoneStatus::class,
            'to_status' => MilestoneStatus::class,
            'metadata' => 'array',
        ];
    }

    public function milestone(): BelongsTo
    {
        return $this->belongsTo(Milestone::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
