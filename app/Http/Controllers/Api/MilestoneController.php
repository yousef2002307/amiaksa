<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\OpenDisputeRequest;
use App\Http\Requests\RequestChangesMilestoneRequest;
use App\Http\Requests\SubmitMilestoneRequest;
use App\Http\Resources\DisputeResource;
use App\Http\Resources\MilestoneAuditResource;
use App\Http\Resources\MilestoneResource;
use App\Http\Resources\PaymentIntentResource;
use App\Models\Milestone;
use App\Services\MilestoneService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MilestoneController extends Controller
{
    public function __construct(
        private readonly MilestoneService $milestoneService,
    ) {}

    public function fund(Request $request, Milestone $milestone): JsonResponse
    {
        $this->authorize('fund', $milestone);

        $result = $this->milestoneService->initiateFunding($milestone, $request->user());

        return response()->json([
            'milestone' => new MilestoneResource($result['milestone']),
            'payment_intent' => new PaymentIntentResource($result['payment_intent']),
        ], 202);
    }

    public function submit(SubmitMilestoneRequest $request, Milestone $milestone): MilestoneResource
    {
        $this->authorize('submit', $milestone);

        $updated = $this->milestoneService->submitDeliverable(
            $milestone,
            $request->user(),
            $request->validated('deliverable_notes'),
        );

        return new MilestoneResource($updated);
    }

    public function requestChanges(RequestChangesMilestoneRequest $request, Milestone $milestone): MilestoneResource
    {
        $this->authorize('requestChanges', $milestone);

        $updated = $this->milestoneService->requestChanges(
            $milestone,
            $request->user(),
            $request->validated('reason'),
        );

        return new MilestoneResource($updated);
    }

    public function approve(Request $request, Milestone $milestone): JsonResponse
    {
        $this->authorize('approve', $milestone);

        $result = $this->milestoneService->approveAndRelease($milestone, $request->user());

        return response()->json([
            'milestone' => new MilestoneResource($result['milestone']),
            'payout' => [
                'freelancer_payout_halalas' => $result['freelancer_payout_halalas'],
                'platform_fee_halalas' => $result['platform_fee_halalas'],
            ],
        ]);
    }

    public function dispute(OpenDisputeRequest $request, Milestone $milestone): JsonResponse
    {
        $this->authorize('dispute', $milestone);

        $dispute = $this->milestoneService->openDispute(
            $milestone,
            $request->user(),
            $request->validated('reason'),
        );

        return (new DisputeResource($dispute))
            ->response()
            ->setStatusCode(201);
    }

    public function audits(Milestone $milestone): AnonymousResourceCollection
    {
        $this->authorize('viewAudit', $milestone);

        return MilestoneAuditResource::collection(
            $this->milestoneService->getAudits($milestone),
        );
    }
}
