<?php

namespace App\Services;

use App\Enums\PaymentIntentStatus;
use App\Models\Milestone;
use App\Models\PaymentIntent;
use App\Repositories\PaymentIntentRepository;
use Illuminate\Support\Str;

class FakePaymentGatewayService
{
    public function __construct(
        private readonly PaymentIntentRepository $paymentIntentRepository,
    ) {}

    public function initiatePayment(Milestone $milestone): PaymentIntent
    {
        $reference = 'pay_'.Str::lower(Str::random(24));

        return $this->paymentIntentRepository->create([
            'milestone_id' => $milestone->id,
            'payment_reference' => $reference,
            'amount_halalas' => $milestone->amount_halalas,
            'status' => PaymentIntentStatus::Pending,
            'gateway_response' => [
                'provider' => 'fake_gateway',
                'payment_reference' => $reference,
                'amount_halalas' => $milestone->amount_halalas,
                'currency' => 'SAR',
                'webhook_endpoint' => '/api/webhooks/payments',
            ],
        ]);
    }

    public function verifyWebhookSignature(string $rawBody, ?string $signatureHeader): bool
    {
        if ($signatureHeader === null || $signatureHeader === '') {
            return false;
        }

        $secret = (string) config('marketplace.webhook_secret');
        $expected = hash_hmac('sha256', $rawBody, $secret);

        return hash_equals($expected, $signatureHeader);
    }
}
