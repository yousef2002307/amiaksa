<?php

namespace App\Http\Resources;

use App\Models\Proposal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Proposal
 */
class ProposalResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'job_posting_id' => $this->job_posting_id,
            'freelancer_id' => $this->freelancer_id,
            'price_halalas' => $this->price_halalas,
            'delivery_days' => $this->delivery_days,
            'cover_letter' => $this->cover_letter,
            'status' => $this->status->value,
            'freelancer' => new UserResource($this->whenLoaded('freelancer')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
