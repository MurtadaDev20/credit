<?php

namespace App\Services;

use App\Enums\BillingCycle;
use App\Enums\SubscriptionStatus;
use App\Enums\TenantStatus;
use App\Enums\UserRole;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TenantService
{
    public function __construct(protected UserAccountService $userAccounts) {}

    public function create(array $data, ?Plan $plan = null, ?array $ownerData = null): Tenant
    {
        return DB::transaction(function () use ($data, $plan, $ownerData) {
            $tenant = Tenant::query()->create([
                'name' => $data['name'],
                'owner_name' => $data['owner_name'] ?? null,
                'slug' => $data['slug'] ?? Str::slug($data['name']),
                'email' => $data['email'] ?? null,
                'phone' => $this->userAccounts->normalizePhone($data['phone'] ?? null),
                'address' => $data['address'] ?? null,
                'notification_days_before_expiry' => $data['notification_days_before_expiry'] ?? 7,
                'status' => $data['status'] ?? TenantStatus::Active,
            ]);

            if ($plan) {
                $this->assignPlan($tenant, $plan, $data['billing_cycle'] ?? BillingCycle::Monthly);
            }

            if ($ownerData) {
                $password = $ownerData['password'] ?? Str::random(10);
                $this->userAccounts->createMarketOwner($tenant, [
                    'name' => $ownerData['name'] ?? $data['owner_name'] ?? $data['name'],
                    'email' => $ownerData['email'] ?? null,
                    'phone' => $ownerData['phone'] ?? $tenant->phone,
                ], $password, mustChange: $ownerData['must_change_password'] ?? true);
            }

            $this->bustPlatformStatsCache();

            return $tenant->fresh(['subscription.plan']);
        });
    }

    protected function bustPlatformStatsCache(): void
    {
        PlatformStatsService::forgetCache();
    }

    public function assignPlan(Tenant $tenant, Plan $plan, BillingCycle $cycle = BillingCycle::Monthly): Subscription
    {
        $startsAt = now();
        $trialEndsAt = now()->addDays($plan->trial_days);
        $endsAt = $cycle === BillingCycle::Yearly
            ? $startsAt->copy()->addYear()
            : $startsAt->copy()->addMonth();

        return Subscription::query()->create([
            'tenant_id' => $tenant->id,
            'plan_id' => $plan->id,
            'status' => SubscriptionStatus::Trial,
            'billing_cycle' => $cycle,
            'payment_status' => 'pending',
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'trial_ends_at' => $trialEndsAt,
        ]);
    }

    public function suspend(Tenant $tenant): void
    {
        $tenant->update(['status' => TenantStatus::Suspended]);
        $this->bustPlatformStatsCache();
    }

    public function activate(Tenant $tenant): void
    {
        $tenant->update(['status' => TenantStatus::Active]);
        $this->bustPlatformStatsCache();
    }

    public function syncMarketOwnerFromAdmin(Tenant $tenant, array $data): void
    {
        $tenant->refresh();

        $phone = $this->userAccounts->normalizePhone($data['phone'] ?? $tenant->phone);

        if ($phone && $tenant->phone !== $phone) {
            $tenant->update(['phone' => $phone]);
        }

        $owner = User::query()
            ->where('tenant_id', $tenant->id)
            ->where('role', UserRole::MarketOwner)
            ->first();

        $ownerPayload = [
            'name' => $data['owner_name'] ?? $tenant->owner_name ?? $tenant->name,
            'phone' => $phone ?? $tenant->phone,
            'password' => $data['owner_password'] ?? null,
            'must_change_password' => (bool) ($data['owner_must_change_password'] ?? false),
            'is_active' => (bool) ($data['owner_is_active'] ?? true),
        ];

        if ($owner) {
            $this->userAccounts->adminUpdateMarketOwner($owner, $ownerPayload);
        } elseif (filled($ownerPayload['phone']) && filled($ownerPayload['password'])) {
            $this->userAccounts->createMarketOwner(
                $tenant,
                $ownerPayload,
                $ownerPayload['password'],
                mustChange: $ownerPayload['must_change_password']
            );
        }
    }

    public function syncSubscriptionFromAdmin(Tenant $tenant, array $data): void
    {
        if (! isset($data['subscription_ends_at'])) {
            return;
        }

        $subscription = $tenant->subscription;

        if (! $subscription) {
            return;
        }

        $subscription->update([
            'plan_id' => $data['subscription_plan_id'] ?? $subscription->plan_id,
            'status' => isset($data['subscription_status'])
                ? SubscriptionStatus::from($data['subscription_status'])
                : $subscription->status,
            'billing_cycle' => isset($data['subscription_billing_cycle'])
                ? BillingCycle::from($data['subscription_billing_cycle'])
                : $subscription->billing_cycle,
            'starts_at' => $data['subscription_starts_at'] ?? $subscription->starts_at,
            'ends_at' => $data['subscription_ends_at'] ?? $subscription->ends_at,
        ]);

        $subscription->refresh();

        if (
            $subscription->status === SubscriptionStatus::Active
            || ($subscription->ends_at && $subscription->trial_ends_at && $subscription->ends_at->gt($subscription->trial_ends_at))
        ) {
            $subscription->update([
                'trial_ends_at' => $subscription->ends_at,
            ]);
        }

        $this->bustPlatformStatsCache();
    }
}
