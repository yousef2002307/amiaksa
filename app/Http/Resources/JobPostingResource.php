<?php

namespace App\Http\Resources;

use App\Models\JobPosting;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin JobPosting
 */
class JobPostingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'client_id' => $this->client_id,
            'title' => $this->title,
            'description' => $this->description,
            'budget_halalas' => $this->budget_halalas,
            'status' => $this->status->value,
            'client' => new UserResource($this->whenLoaded('client')),
            'proposals' => ProposalResource::collection($this->whenLoaded('proposals')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
