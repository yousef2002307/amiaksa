<?php

namespace Database\Factories;

use App\Enums\PaymentIntentStatus;
use App\Models\Milestone;
use App\Models\PaymentIntent;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PaymentIntent>
 */
class PaymentIntentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'milestone_id' => Milestone::factory(),
            'payment_reference' => 'pay_'.Str::lower(Str::random(24)),
            'amount_halalas' => 100000,
            'status' => PaymentIntentStatus::Pending,
            'gateway_response' => ['provider' => 'fake_gateway', 'currency' => 'SAR'],
            'confirmed_at' => null,
        ];
    }
}
