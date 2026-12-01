<?php

namespace App\Http\Resources;

use App\Models\Milestone;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Milestone
 */
class MilestoneResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'contract_id' => $this->contract_id,
            'sequence' => $this->sequence,
            'title' => $this->title,
            'description' => $this->description,
            'amount_halalas' => $this->amount_halalas,
            'status' => $this->status->value,
            'deliverable_notes' => $this->deliverable_notes,
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'approved_at' => $this->approved_at?->toIso8601String(),
            'released_at' => $this->released_at?->toIso8601String(),
            'payment_intents' => PaymentIntentResource::collection($this->whenLoaded('paymentIntents')),
            'dispute' => new DisputeResource($this->whenLoaded('dispute')),
        ];
    }
}
