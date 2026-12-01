<?php

use App\Http\Controllers\Api\ContractController;
use App\Http\Controllers\Api\DisputeController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\JobPostingController;
use App\Http\Controllers\Api\MilestoneController;
use App\Http\Controllers\Api\ProposalController;
use App\Http\Controllers\Api\WalletController;
use App\Http\Controllers\Api\WebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);

// Payment gateway webhooks are authenticated via HMAC X-Webhook-Signature rather than user bearer tokens.
Route::post('/webhooks/payments', [WebhookController::class, 'payment']);

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/me', [WalletController::class, 'me']);
    Route::get('/wallet', [WalletController::class, 'balance']);

    // Jobs & Proposals
    Route::get('/jobs', [JobPostingController::class, 'index']);
    Route::post('/jobs', [JobPostingController::class, 'store'])->middleware('role:client');
    Route::get('/jobs/{job}', [JobPostingController::class, 'show']);

    Route::get('/jobs/{job}/proposals', [ProposalController::class, 'index']);
    Route::post('/jobs/{job}/proposals', [ProposalController::class, 'store'])->middleware('role:freelancer');
    Route::post('/proposals/{proposal}/accept', [ProposalController::class, 'accept'])->middleware('role:client');

    // Contracts
    Route::get('/contracts', [ContractController::class, 'index']);
    Route::get('/contracts/{contract}', [ContractController::class, 'show']);

    // Milestones & Escrow
    Route::post('/milestones/{milestone}/fund', [MilestoneController::class, 'fund'])
        ->middleware(['role:client', 'idempotent']);
    Route::post('/milestones/{milestone}/submit', [MilestoneController::class, 'submit'])
        ->middleware('role:freelancer');
    Route::post('/milestones/{milestone}/request-changes', [MilestoneController::class, 'requestChanges'])
        ->middleware('role:client');
    Route::post('/milestones/{milestone}/approve', [MilestoneController::class, 'approve'])
        ->middleware(['role:client', 'idempotent']);
    Route::post('/milestones/{milestone}/dispute', [MilestoneController::class, 'dispute'])
        ->middleware('role:client,freelancer');
    Route::get('/milestones/{milestone}/audits', [MilestoneController::class, 'audits']);

    // Disputes
    Route::get('/disputes', [DisputeController::class, 'index'])->middleware('role:admin');
    Route::get('/disputes/{dispute}', [DisputeController::class, 'show']);
    Route::post('/disputes/{dispute}/resolve', [DisputeController::class, 'resolve'])
        ->middleware(['role:admin', 'idempotent']);
});
