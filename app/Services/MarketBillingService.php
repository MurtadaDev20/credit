<?php

namespace App\Services;

use App\Enums\BillingCycle;
use App\Enums\MarketBillingState;
use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Support\Money;
use App\Support\WhatsApp;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/** What the markets owe the platform for their subscriptions, not what customers owe the markets. */
class MarketBillingService
{
    public const SOON_DAYS = 7;

    /**
     * Every market with billing_state, amount_due (one period's price) and billing_ends_at of its latest subscription,
     * the ones to call first.
     */
    public function markets(): Builder
    {
        $now = now()->toDateTimeString();

        $markets = Tenant::withTrashed()
            ->leftJoin('subscriptions as s', fn ($join) => $join
                ->on('s.tenant_id', '=', 'tenants.id')
                ->whereRaw('s.id = (select max(latest.id) from subscriptions latest where latest.tenant_id = tenants.id)'))
            ->leftJoin('plans as p', 'p.id', '=', 's.plan_id')
            ->select('tenants.*', 's.ends_at as billing_ends_at')
            ->selectRaw('case when s.billing_cycle = ? then p.price_yearly else p.price_monthly end as period_price', [BillingCycle::Yearly->value])
            // Must agree with Subscription::isValid(), which decides who can log in.
            ->selectRaw("case
                when s.id is null then 'none'
                when s.status = 'cancelled' then 'cancelled'
                when s.status = 'expired' or s.ends_at < ? then 'expired'
                when s.status = 'trial' and s.ends_at is null and s.trial_ends_at < ? then 'expired'
                when s.payment_status = 'paid' then 'paid'
                when s.status = 'trial' and (s.trial_ends_at is null or s.trial_ends_at >= ?) then 'trial'
                else 'unpaid' end as billing_state", [$now, $now, $now]);

        return Tenant::query()
            ->fromSub($markets, 'tenants')
            ->select('tenants.*')
            ->selectRaw("case when billing_state in ('expired', 'unpaid') then period_price else 0 end as amount_due")
            ->withCasts(['billing_state' => MarketBillingState::class, 'billing_ends_at' => 'datetime', 'amount_due' => 'integer', 'period_price' => 'integer'])
            ->orderByRaw("case billing_state when 'expired' then 1 when 'unpaid' then 2 when 'trial' then 3 when 'paid' then 4 else 5 end")
            ->orderBy('billing_ends_at')
            ->orderBy('id');
    }

    /** @return array{counts: array<string, int>, due: array<string, int>, soon: int} */
    public function summary(): array
    {
        $markets = $this->markets()->get();
        $byState = $markets->groupBy(fn (Tenant $market) => $market->billing_state->value);

        return [
            'counts' => collect(MarketBillingState::cases())->mapWithKeys(fn ($state) => [$state->value => $byState->get($state->value)?->count() ?? 0])->all(),
            'due' => collect(MarketBillingState::cases())->mapWithKeys(fn ($state) => [$state->value => (int) $byState->get($state->value)?->sum('amount_due')])->all(),
            'soon' => $markets->filter(fn (Tenant $market) => $this->endsSoon($market))->count(),
        ];
    }

    public function endsSoon(Tenant $market): bool
    {
        return in_array($market->billing_state, [MarketBillingState::Paid, MarketBillingState::Unpaid, MarketBillingState::Trial], true)
            && $market->billing_ends_at?->lte(now()->addDays(self::SOON_DAYS));
    }

    /** A payment starts a new period on the day it is recorded, whatever was left of the old one. */
    public function endDateAfterPayment(BillingCycle $cycle): CarbonInterface
    {
        return $cycle === BillingCycle::Yearly ? today()->addYearNoOverflow() : today()->addMonthNoOverflow();
    }

    public function price(Tenant $market, BillingCycle $cycle): int
    {
        $plan = $market->subscription?->plan;

        return (int) ($cycle === BillingCycle::Yearly ? $plan?->price_yearly : $plan?->price_monthly);
    }

    public function recordPayment(Tenant $market, BillingCycle $cycle, CarbonInterface $endsAt): void
    {
        DB::transaction(function () use ($market, $cycle, $endsAt): void {
            /** @var Subscription $subscription */
            $subscription = $market->subscription()->firstOrFail();
            $endsAt = $endsAt->copy()->endOfDay();

            $subscription->update([
                'status' => SubscriptionStatus::Active,
                'billing_cycle' => $cycle,
                'payment_status' => 'paid',
                'starts_at' => now(),
                'ends_at' => $endsAt,
                'trial_ends_at' => $endsAt,
            ]);

            app(AuditLogService::class)->log('subscription.paid', $subscription, [
                'market' => $market->name,
                'billing_cycle' => $cycle->value,
                'amount' => $this->price($market, $cycle),
                'ends_at' => $endsAt->toDateString(),
            ]);
        });

        PlatformStatsService::forgetCache();
    }

    public function whatsAppLink(Tenant $market): ?string
    {
        $greeting = 'مرحباً '.($market->owner_name ?: $market->name).'، معك '.app(SettingService::class)->platformName().'. ';
        $date = $market->billing_ends_at?->format('Y-m-d');
        $price = Money::format($market->period_price ?? 0);

        return WhatsApp::link($market->phone, $greeting.match ($market->billing_state) {
            MarketBillingState::Expired => "انتهى اشتراك «{$market->name}»".($date ? " بتاريخ {$date}" : '').". مبلغ التجديد {$price}. يرجى التسديد لتفعيل الاشتراك.",
            MarketBillingState::Unpaid => "نذكركم بتسديد اشتراك «{$market->name}» بمبلغ {$price}.",
            MarketBillingState::Trial => "الفترة التجريبية لـ«{$market->name}» مستمرة".($date ? " والاشتراك لغاية {$date}" : '').". مبلغ الاشتراك {$price}.",
            MarketBillingState::Paid => "اشتراك «{$market->name}» ساري".($date ? " لغاية {$date}" : '').'.',
            default => "بخصوص اشتراك «{$market->name}».",
        });
    }
}
