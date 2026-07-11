<?php

namespace App\Models;

use App\Enums\BillingCycle;
use App\Enums\SubscriptionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subscription extends Model
{
    protected $fillable = [
        'tenant_id',
        'plan_id',
        'status',
        'billing_cycle',
        'payment_status',
        'starts_at',
        'ends_at',
        'trial_ends_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => SubscriptionStatus::class,
            'billing_cycle' => BillingCycle::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'trial_ends_at' => 'datetime',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function isValid(): bool
    {
        if (! in_array($this->status, [SubscriptionStatus::Active, SubscriptionStatus::Trial], true)) {
            return false;
        }

        if ($this->ends_at && $this->ends_at->isPast()) {
            return false;
        }

        // Respect trial end only when the subscription wasn't extended beyond the trial window.
        if (
            $this->status === SubscriptionStatus::Trial
            && $this->trial_ends_at?->isPast()
            && (! $this->ends_at || $this->ends_at->lte($this->trial_ends_at))
        ) {
            return false;
        }

        return true;
    }
}
