<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MembershipHistory extends Model
{
    protected $fillable = [
        'user_id',
        'membership_plan_id',
        'plan_name',
        'event_type',
        'purchased_at',
        'starts_at',
        'expires_at',
        'duration_months',
        'original_price',
        'discount_amount',
        'final_price',
        'offer_title',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'purchased_at' => 'datetime',
            'expires_at' => 'datetime',
            'duration_months' => 'integer',
            'original_price' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'final_price' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function membershipPlan(): BelongsTo
    {
        return $this->belongsTo(MembershipPlan::class);
    }
}
