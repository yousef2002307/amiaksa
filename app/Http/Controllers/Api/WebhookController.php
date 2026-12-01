<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentWebhookRequest;
use App\Services\FakePaymentGatewayService;
use App\Services\MilestoneService;
use Illuminate\Http\JsonResponse;

class WebhookController extends Controller
{
    public function __construct(
        private readonly FakePaymentGatewayService $paymentGateway,
        private readonly MilestoneService $milestoneService,
    ) {}

    public function payment(PaymentWebhookRequest $request): JsonResponse
    {
        if (! $this->paymentGateway->verifyWebhookSignature(
            (string) $request->getContent(),
            $request->header('X-Webhook-Signature'),
        )) {
            return response()->json([
                'error' => 'invalid_webhook_signature',
                'message' => 'Invalid or missing X-Webhook-Signature header.',
            ], 401);
        }

        $result = $this->milestoneService->handlePaymentWebhook(
            $request->validated('payment_reference'),
            $request->validated('status'),
            $request->validated(),
        );

        return response()->json($result);
    }
}
