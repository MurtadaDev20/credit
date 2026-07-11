<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\TenantStatus;
use App\Models\Customer;
use App\Models\DebtTransaction;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Tenant;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PlatformStatsService
{
    public function stats(): array
    {
        return Cache::remember('filament.admin.platform_stats', now()->addMinutes(2), function () {
            $now = now();

            $tenantAgg = Tenant::query()
                ->toBase()
                ->selectRaw('count(*) as total')
                ->selectRaw('sum(case when status = ? then 1 else 0 end) as active', [TenantStatus::Active->value])
                ->selectRaw('sum(case when status = ? then 1 else 0 end) as suspended', [TenantStatus::Suspended->value])
                ->selectRaw(
                    'sum(case when month(created_at) = ? and year(created_at) = ? then 1 else 0 end) as new_month',
                    [$now->month, $now->year]
                )
                ->selectRaw(
                    'sum(case when date(created_at) = ? then 1 else 0 end) as new_today',
                    [$now->toDateString()]
                )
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

            $customerAgg = Customer::query()
                ->toBase()
                ->selectRaw('count(*) as total')
                ->selectRaw('sum(case when balance > 0 then 1 else 0 end) as with_debt')
                ->selectRaw('coalesce(sum(balance), 0) as debt_total')
                ->selectRaw(
                    'sum(case when month(created_at) = ? and year(created_at) = ? then 1 else 0 end) as new_month',
                    [$now->month, $now->year]
                )
                ->first();

            $purchasesToday = (int) DebtTransaction::query()
                ->whereDate('transaction_date', $now->toDateString())
                ->sum('total');

            $purchasesMonth = (int) DebtTransaction::query()
                ->whereMonth('transaction_date', $now->month)
                ->whereYear('transaction_date', $now->year)
                ->sum('total');

            $collectionsToday = (int) Payment::query()
                ->where('status', PaymentStatus::Completed)
                ->whereDate('paid_at', $now->toDateString())
                ->sum('amount');

            $collectionsMonth = (int) Payment::query()
                ->where('status', PaymentStatus::Completed)
                ->whereMonth('paid_at', $now->month)
                ->whereYear('paid_at', $now->year)
                ->sum('amount');

            $avgDebtPerCustomer = ((int) ($customerAgg->with_debt ?? 0)) > 0
                ? (int) round(((int) ($customerAgg->debt_total ?? 0)) / (int) $customerAgg->with_debt)
                : 0;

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
                'customers_with_debt' => (int) ($customerAgg->with_debt ?? 0),
                'new_customers_month' => (int) ($customerAgg->new_month ?? 0),
                'total_debt' => (int) ($customerAgg->debt_total ?? 0),
                'avg_debt' => $avgDebtPerCustomer,
                'debt_transactions' => DebtTransaction::query()->count(),
                'purchases_today' => $purchasesToday,
                'purchases_month' => $purchasesMonth,
                'collections_today' => $collectionsToday,
                'collections_month' => $collectionsMonth,
                'plans_count' => Plan::query()->where('is_active', true)->count(),
            ];
        });
    }

    /**
     * @return array{labels: list<string>, purchases: list<int>, collections: list<int>}
     */
    public function monthlyActivity(int $months = 6): array
    {
        return Cache::remember("filament.admin.monthly_activity.{$months}", now()->addMinutes(5), function () use ($months) {
            $labels = [];
            $purchases = [];
            $collections = [];

            for ($i = $months - 1; $i >= 0; $i--) {
                $date = now()->startOfMonth()->subMonths($i);
                $labels[] = $date->translatedFormat('M Y');

                $purchases[] = (int) DebtTransaction::query()
                    ->whereMonth('transaction_date', $date->month)
                    ->whereYear('transaction_date', $date->year)
                    ->sum('total');

                $collections[] = (int) Payment::query()
                    ->where('status', PaymentStatus::Completed)
                    ->whereMonth('paid_at', $date->month)
                    ->whereYear('paid_at', $date->year)
                    ->sum('amount');
            }

            return compact('labels', 'purchases', 'collections');
        });
    }

    public function topMarketsByDebt(int $limit = 8): Collection
    {
        return Cache::remember("filament.admin.top_markets_debt.{$limit}", now()->addMinutes(3), function () use ($limit) {
            return Tenant::query()
                ->withCount('customers')
                ->withSum('customers', 'balance')
                ->orderByDesc('customers_sum_balance')
                ->limit($limit)
                ->get()
                ->map(fn (Tenant $tenant) => [
                    'id' => $tenant->id,
                    'name' => $tenant->name,
                    'slug' => $tenant->slug,
                    'customers_count' => (int) $tenant->customers_count,
                    'debt_total' => (int) ($tenant->customers_sum_balance ?? 0),
                    'status' => $tenant->status?->label() ?? '—',
                ]);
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

    public static function forgetCache(): void
    {
        Cache::forget('filament.admin.platform_stats');

        foreach ([6, 12] as $months) {
            Cache::forget("filament.admin.monthly_activity.{$months}");
        }

        foreach ([5, 6, 8, 10] as $limit) {
            Cache::forget("filament.admin.top_markets_debt.{$limit}");
            Cache::forget("filament.admin.top_markets_customers.{$limit}");
            Cache::forget("filament.admin.recent_markets.{$limit}");
        }
    }
}
