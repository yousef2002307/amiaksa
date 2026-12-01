<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Platform Fee (Basis Points)
    |--------------------------------------------------------------------------
    | 1000 basis points = 10.00% platform fee deducted on milestone release.
    */
    'platform_fee_bps' => (int) env('MARKETPLACE_FEE_BPS', 1000),

    /*
    |--------------------------------------------------------------------------
    | Contract Milestone Limits
    |--------------------------------------------------------------------------
    */
    'min_milestones_per_contract' => 1,
    'max_milestones_per_contract' => 10,

    /*
    |--------------------------------------------------------------------------
    | Simulated Payment Gateway Webhook Secret
    |--------------------------------------------------------------------------
    */
    'webhook_secret' => env('PAYMENT_WEBHOOK_SECRET', 'local-dev-webhook-secret'),

    /*
    |--------------------------------------------------------------------------
    | Minimum Freelancer Withdrawal (in Halalas)
    |--------------------------------------------------------------------------
    | 10,000 halalas = SAR 100.00
    */
    'min_withdrawal_halalas' => 10000,
];
