<?php

namespace App\Services;

use App\Models\Subscription;
use App\Models\Tenant;
use Carbon\Carbon;

class SubscriptionService
{
    public function daysRemaining(Tenant $tenant): ?int
    {
        $subscription = $tenant->subscription;

        if (! $subscription?->ends_at) {
            return null;
        }

        return (int) now()->startOfDay()->diffInDays($subscription->ends_at->startOfDay(), false);
    }

    public function shouldShowBanner(Tenant $tenant): bool
    {
        $days = $this->daysRemaining($tenant);

        if ($days === null || $days < 0) {
            return false;
        }

        return $days <= ($tenant->notification_days_before_expiry ?? 7);
    }

    public function isExpired(Tenant $tenant): bool
    {
        $days = $this->daysRemaining($tenant);

        return $days !== null && $days < 0;
    }
}
