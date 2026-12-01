<?php

namespace App\Http\Controllers\Api;

use App\Enums\DisputeResolution;
use App\Http\Controllers\Controller;
use App\Http\Requests\ResolveDisputeRequest;
use App\Http\Resources\DisputeResource;
use App\Models\Dispute;
use App\Services\DisputeService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DisputeController extends Controller
{
    public function __construct(
        private readonly DisputeService $disputeService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Dispute::class);

        $disputes = $this->disputeService->listAll((int) $request->integer('per_page', 15));

        return DisputeResource::collection($disputes);
    }

    public function show(Dispute $dispute): DisputeResource
    {
        $this->authorize('view', $dispute);

        return new DisputeResource($dispute->load(['milestone.contract', 'opener', 'resolver']));
    }

    public function resolve(ResolveDisputeRequest $request, Dispute $dispute): DisputeResource
    {
        $this->authorize('resolve', $dispute);

        $resolved = $this->disputeService->resolve(
            $dispute,
            $request->user(),
            DisputeResolution::from($request->validated('resolution')),
            $request->validated('client_percent') !== null ? (int) $request->validated('client_percent') : null,
            $request->validated('freelancer_percent') !== null ? (int) $request->validated('freelancer_percent') : null,
            $request->validated('notes'),
        );

        return new DisputeResource($resolved);
    }
}
