<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreJobPostingRequest;
use App\Http\Resources\JobPostingResource;
use App\Models\JobPosting;
use App\Services\JobService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class JobPostingController extends Controller
{
    public function __construct(
        private readonly JobService $jobService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $jobs = $this->jobService->listOpenJobs((int) $request->integer('per_page', 15));

        return JobPostingResource::collection($jobs);
    }

    public function store(StoreJobPostingRequest $request): JsonResponse
    {
        $this->authorize('create', JobPosting::class);

        $job = $this->jobService->createJob($request->user(), $request->validated());

        return (new JobPostingResource($job))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, JobPosting $job): JobPostingResource
    {
        $job->load('client');

        if ($request->user()->can('viewProposals', $job)) {
            $job->load('proposals.freelancer');
        }

        return new JobPostingResource($job);
    }
}
