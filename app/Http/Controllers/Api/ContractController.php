<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ContractResource;
use App\Models\Contract;
use App\Repositories\ContractRepository;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ContractController extends Controller
{
    public function __construct(
        private readonly ContractRepository $contractRepository,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $contracts = $this->contractRepository->paginateForUser(
            $request->user(),
            (int) $request->integer('per_page', 15),
        );

        return ContractResource::collection($contracts);
    }

    public function show(Contract $contract): ContractResource
    {
        $this->authorize('view', $contract);

        return new ContractResource(
            $contract->load(['jobPosting', 'proposal', 'client', 'freelancer', 'milestones']),
        );
    }
}
