<?php

namespace App\Repositories;

use App\Enums\PaymentIntentStatus;
use App\Models\PaymentIntent;

class PaymentIntentRepository
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): PaymentIntent
    {
        return PaymentIntent::query()->create($attributes);
    }

    public function findByReferenceForUpdate(string $paymentReference): ?PaymentIntent
    {
        return PaymentIntent::query()
            ->where('payment_reference', $paymentReference)
            ->lockForUpdate()
            ->first();
    }

    public function findActivePendingForMilestone(int $milestoneId): ?PaymentIntent
    {
        return PaymentIntent::query()
            ->where('milestone_id', $milestoneId)
            ->where('status', PaymentIntentStatus::Pending)
            ->latest('id')
            ->first();
    }
}
