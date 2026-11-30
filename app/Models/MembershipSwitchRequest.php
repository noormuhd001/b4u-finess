<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MembershipSwitchRequest extends Model
{
    protected $fillable = [
        'user_id',
        'current_plan_name',
        'requested_plan_id',
        'requested_plan_name',
        'request_type',
        'duration_months',
        'quoted_amount',
        'status',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'duration_months' => 'integer',
            'quoted_amount' => 'decimal:2',
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function requestedPlan(): BelongsTo
    {
        return $this->belongsTo(MembershipPlan::class, 'requested_plan_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
