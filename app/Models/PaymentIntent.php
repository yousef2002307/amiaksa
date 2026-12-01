<?php

namespace App\Models;

use App\Enums\PaymentIntentStatus;
use Database\Factories\PaymentIntentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['milestone_id', 'payment_reference', 'amount_halalas', 'status', 'gateway_response', 'confirmed_at'])]
class PaymentIntent extends Model
{
    /** @use HasFactory<PaymentIntentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_halalas' => 'integer',
            'status' => PaymentIntentStatus::class,
            'gateway_response' => 'array',
            'confirmed_at' => 'datetime',
        ];
    }

    public function milestone(): BelongsTo
    {
        return $this->belongsTo(Milestone::class);
    }
}
