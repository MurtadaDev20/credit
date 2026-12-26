<?php

namespace App\Services;

use App\Enums\ContractStatus;
use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\TenantStatus;
use App\Models\Customer;
use App\Models\Installment;
use App\Models\InstallmentContract;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Tenant;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PlatformStatsService
{
    public function stats(): array
    {
        return Cache::remember('filament.admin.installments.stats', now()->addMinutes(2), function () {
            $now = now();
            $today = [$now->copy()->startOfDay(), $now->copy()->endOfDay()];
            $month = [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()];

            $tenantAgg = Tenant::query()
                ->toBase()
                ->selectRaw('count(*) as total')
                ->selectRaw('sum(case when status = ? then 1 else 0 end) as active', [TenantStatus::Active->value])
                ->selectRaw('sum(case when status = ? then 1 else 0 end) as suspended', [TenantStatus::Suspended->value])
                ->selectRaw('sum(case when created_at between ? and ? then 1 else 0 end) as new_month', $month)
                ->selectRaw('sum(case when created_at between ? and ? then 1 else 0 end) as new_today', $today)
                ->first();

            $latestSubs = DB::table('subscriptions as s')
                ->whereRaw('s.id = (select max(s2.id) from subscriptions s2 where s2.tenant_id = s.tenant_id)');

            $expiredMarkets = (clone $latestSubs)
                ->whereNotNull('s.ends_at')
                ->where('s.ends_at', '<', $now)
                ->count();

            $expiringSoon = (clone $latestSubs)
                ->whereNotNull('s.ends_at')
                ->whereBetween('s.ends_at', [$now, $now->copy()->addDays(7)])
                ->count();

            $trialSubs = (clone $latestSubs)
                ->where('s.status', SubscriptionStatus::Trial->value)
                ->count();

            $activeSubs = (clone $latestSubs)
                ->where('s.status', SubscriptionStatus::Active->value)
                ->count();

            // An old overpaid account must not hide what the other customers owe.
            $customerAgg = Customer::query()
                ->toBase()
                ->selectRaw('count(*) as total')
                ->selectRaw('sum(case when balance > 0 then 1 else 0 end) as with_balance')
                ->selectRaw('sum(case when balance > 0 then balance else 0 end) as remaining')
                ->selectRaw('sum(case when created_at between ? and ? then 1 else 0 end) as new_month', $month)
                ->first();

            $overdueAgg = Installment::query()
                ->overdue()
                ->toBase()
                ->selectRaw('count(*) as total, sum(amount - paid_amount) as amount')
                ->first();

            return [
                'total_markets' => (int) ($tenantAgg->total ?? 0),
                'active_markets' => (int) ($tenantAgg->active ?? 0),
                'suspended_markets' => (int) ($tenantAgg->suspended ?? 0),
                'expired_markets' => $expiredMarkets,
                'expiring_soon' => $expiringSoon,
                'trial_subscriptions' => $trialSubs,
                'active_subscriptions' => $activeSubs,
                'new_this_month' => (int) ($tenantAgg->new_month ?? 0),
                'new_today' => (int) ($tenantAgg->new_today ?? 0),
                'total_customers' => (int) ($customerAgg->total ?? 0),
                'customers_with_balance' => (int) ($customerAgg->with_balance ?? 0),
                'new_customers_month' => (int) ($customerAgg->new_month ?? 0),
                'total_remaining' => (int) ($customerAgg->remaining ?? 0),
                'overdue_amount' => (int) ($overdueAgg->amount ?? 0),
                'overdue_count' => (int) ($overdueAgg->total ?? 0),
                'active_contracts' => InstallmentContract::query()->where('status', ContractStatus::Active)->count(),
                'collections_today' => $this->collected($today),
                'collections_month' => $this->collected($month),
                'plans_count' => Plan::query()->where('is_active', true)->count(),
            ];
        });
    }

    /**
     * New contracts by contract date (cancelled ones excluded) against the money collected.
     *
     * @return array{labels: list<string>, contracts: list<int>, collections: list<int>}
     */
    public function monthlyActivity(int $months = 6): array
    {
        return Cache::remember("filament.admin.installments.monthly_activity.{$months}", now()->addMinutes(5), function () use ($months) {
            $labels = [];
            $contracts = [];
            $collections = [];

            for ($i = $months - 1; $i >= 0; $i--) {
                $date = now()->startOfMonth()->subMonths($i);
                $month = [$date, $date->copy()->endOfMonth()];

                $labels[] = $date->translatedFormat('M Y');
                $contracts[] = (int) InstallmentContract::query()
                    ->where('status', '!=', ContractStatus::Cancelled)
                    ->whereBetween('contract_date', $month)
                    ->sum('total_price');
                $collections[] = $this->collected($month);
            }

            return compact('labels', 'contracts', 'collections');
        });
    }

    public function topMarketsByCustomers(int $limit = 8): Collection
    {
        return Cache::remember("filament.admin.top_markets_customers.{$limit}", now()->addMinutes(3), function () use ($limit) {
            return Tenant::query()
                ->withCount('customers')
                ->with(['subscription.plan'])
                ->orderByDesc('customers_count')
                ->limit($limit)
                ->get()
                ->map(fn (Tenant $tenant) => [
                    'id' => $tenant->id,
                    'name' => $tenant->name,
                    'slug' => $tenant->slug,
                    'customers_count' => (int) $tenant->customers_count,
                    'plan' => $tenant->subscription?->plan?->name ?? '—',
                    'max_customers' => $tenant->effectiveMaxCustomers(),
                ]);
        });
    }

    public function recentMarkets(int $limit = 6): Collection
    {
        return Cache::remember("filament.admin.recent_markets.{$limit}", now()->addMinutes(2), function () use ($limit) {
            return Tenant::query()
                ->with(['subscription.plan'])
                ->latest()
                ->limit($limit)
                ->get();
        });
    }

    /** @param  array{0: CarbonInterface, 1: CarbonInterface}  $period */
    private function collected(array $period): int
    {
        return (int) Payment::query()
            ->where('status', PaymentStatus::Completed)
            ->whereBetween('paid_at', $period)
            ->sum('amount');
    }

    public static function forgetCache(): void
    {
        Cache::forget('filament.admin.installments.stats');

        foreach ([6, 12] as $months) {
            Cache::forget("filament.admin.installments.monthly_activity.{$months}");
        }

        foreach ([5, 6, 8, 10] as $limit) {
            Cache::forget("filament.admin.top_markets_customers.{$limit}");
            Cache::forget("filament.admin.recent_markets.{$limit}");
        }
    }
}
