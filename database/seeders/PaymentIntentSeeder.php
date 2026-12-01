<?php

namespace Database\Seeders;

use App\Enums\PaymentIntentStatus;
use App\Models\Milestone;
use App\Models\PaymentIntent;
use Illuminate\Database\Seeder;

class PaymentIntentSeeder extends Seeder
{
    public function run(): void
    {
        $milestones = Milestone::query()->orderBy('sequence')->get();

        foreach ($milestones as $milestone) {
            $reference = "pay_seeded_milestone_{$milestone->sequence}";

            PaymentIntent::query()->firstOrCreate(
                ['payment_reference' => $reference],
                [
                    'milestone_id' => $milestone->id,
                    'amount_halalas' => $milestone->amount_halalas,
                    'status' => PaymentIntentStatus::Succeeded,
                    'gateway_response' => [
                        'provider' => 'fake_gateway',
                        'payment_reference' => $reference,
                        'status' => 'succeeded',
                    ],
                    'confirmed_at' => now()->subDays(2),
                ],
            );
        }
    }
}
