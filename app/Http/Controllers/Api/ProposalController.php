<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AcceptProposalRequest;
use App\Http\Requests\StoreProposalRequest;
use App\Http\Resources\ContractResource;
use App\Http\Resources\ProposalResource;
use App\Models\JobPosting;
use App\Models\Proposal;
use App\Repositories\ProposalRepository;
use App\Services\ProposalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProposalController extends Controller
{
    public function __construct(
        private readonly ProposalService $proposalService,
        private readonly ProposalRepository $proposalRepository,
    ) {}

    public function index(JobPosting $job): AnonymousResourceCollection
    {
        $this->authorize('viewProposals', $job);

        return ProposalResource::collection(
            $this->proposalRepository->listByJobPosting($job->id),
        );
    }

    public function store(StoreProposalRequest $request, JobPosting $job): JsonResponse
    {
        $this->authorize('create', Proposal::class);

        $proposal = $this->proposalService->submitProposal(
            $job,
            $request->user(),
            $request->validated(),
        );

        return (new ProposalResource($proposal))
            ->response()
            ->setStatusCode(201);
    }

    public function accept(AcceptProposalRequest $request, Proposal $proposal): JsonResponse
    {
        $this->authorize('accept', $proposal);

        $contract = $this->proposalService->acceptProposal(
            $proposal,
            $request->user(),
            $request->validated('milestones'),
        );

        return (new ContractResource($contract))
            ->response()
            ->setStatusCode(201);
    }
}
