<?php

namespace Tests\Feature;

use App\Enums\MarketBillingState;
use App\Filament\Admin\Widgets\MarketBillingStatsWidget;
use App\Filament\Admin\Widgets\MarketBillingWidget;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Services\MarketBillingService;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class MarketBillingTest extends TestCase
{
    private Plan $plan;

    protected function setUp(): void
    {
        parent::setUp();

        // TestCase guarantees an in-memory database: every test starts empty and nothing is ever dropped.
        $this->artisan('migrate');
        $this->withoutVite();
        $this->travelTo('2027-01-10 12:00:00');

        $this->plan = Plan::create(['name' => 'P', 'slug' => 'p', 'price_monthly' => 7000, 'price_yearly' => 99000, 'max_users' => 3, 'max_customers' => 10, 'is_active' => true]);
        $this->actingAs(User::create(['name' => 'Admin', 'email' => 'admin@x.test', 'password' => 'x', 'role' => 'super_admin', 'is_super_admin' => true, 'is_active' => true]));
    }

    public function test_each_market_gets_its_state_and_what_it_owes(): void
    {
        $expected = [
            'ended' => ['expired', 7000], 'ended-paid' => ['expired', 7000], 'marked-expired' => ['expired', 7000], 'trial-over' => ['expired', 7000],
            'unpaid' => ['unpaid', 7000], 'unpaid-yearly' => ['unpaid', 99000], 'after-trial' => ['unpaid', 7000],
            'trial' => ['trial', 0], 'paid' => ['paid', 0], 'cancelled' => ['cancelled', 0], 'none' => ['none', 0],
        ];
        $this->market('ended', ['ends_at' => '2027-01-09']);
        $this->market('ended-paid', ['ends_at' => '2027-01-09', 'payment_status' => 'paid']);
        $this->market('marked-expired', ['status' => 'expired']);
        $this->market('trial-over', ['status' => 'trial', 'ends_at' => null, 'trial_ends_at' => '2027-01-01']);
        $this->market('unpaid');
        $this->market('unpaid-yearly', ['billing_cycle' => 'yearly']);
        $this->market('after-trial', ['status' => 'trial', 'trial_ends_at' => '2027-01-05']);
        $this->market('trial', ['status' => 'trial', 'trial_ends_at' => '2027-01-20']);
        $this->market('paid', ['payment_status' => 'paid']);
        $this->market('cancelled', ['status' => 'cancelled']);
        Tenant::create(['name' => 'none', 'slug' => 'none', 'status' => 'active']);
        $this->market('deleted')->delete();

        $markets = app(MarketBillingService::class)->markets()->get();
        $this->assertEquals($expected, $markets->mapWithKeys(fn ($m) => [$m->slug => [$m->billing_state->value, $m->amount_due]])->all());
        $this->assertSame('expired', $markets->first()->billing_state->value);

        // Nobody shown as expired can log in, and everybody shown as running can.
        foreach ($markets->whereNotNull('subscription') as $market) {
            $running = in_array($market->billing_state, [MarketBillingState::Paid, MarketBillingState::Unpaid, MarketBillingState::Trial], true);
            $this->assertSame($market->subscription->isValid(), $running, $market->slug);
        }

        $summary = app(MarketBillingService::class)->summary();
        $this->assertSame([4, 28000, 3, 113000, 1], [$summary['counts']['expired'], $summary['due']['expired'], $summary['counts']['unpaid'], $summary['due']['unpaid'], $summary['counts']['paid']]);
    }

    public function test_only_the_latest_subscription_counts(): void
    {
        $market = $this->market('a', ['ends_at' => '2026-12-01']);
        $this->subscribe($market, ['payment_status' => 'paid']);

        $this->assertSame(MarketBillingState::Paid, app(MarketBillingService::class)->markets()->sole()->billing_state);
    }

    public function test_dashboard_lists_filters_and_gives_the_contact_links(): void
    {
        $this->get('/admin')->assertOk();

        $late = $this->market('late', ['ends_at' => '2027-01-05'], ['name' => 'سوق متأخر', 'owner_name' => 'حسن', 'phone' => '07712345678']);
        $paid = $this->market('good', ['payment_status' => 'paid'], ['name' => 'سوق دافع', 'phone' => '123']);

        Livewire::test(MarketBillingWidget::class)->assertCanSeeTableRecords([$late, $paid])
            ->assertSee(['سوق متأخر', 'حسن', 'منتهي', '7,000 د.ع', 'انتهى قبل 5 يوم', 'tel:07712345678'])
            ->assertSee('wa.me/9647712345678', false)
            ->assertTableActionHidden('whatsapp', $paid->id)
            ->assertTableActionHidden('recordPayment', $paid->id)->assertTableActionVisible('recordPayment', $late->id)
            ->filterTable('billing_state', 'paid')->assertCanSeeTableRecords([$paid])->assertCanNotSeeTableRecords([$late])
            ->resetTableFilters()->searchTable('حسن')->assertCanSeeTableRecords([$late])->assertCanNotSeeTableRecords([$paid]);

        Livewire::test(MarketBillingStatsWidget::class)->assertSee(['منتهية', 'مبلغ التجديد: 7,000 د.ع', 'دافعة']);
    }

    public function test_recording_a_payment_renews_and_opens_the_market(): void
    {
        $market = $this->market('late', ['ends_at' => '2026-12-01']);

        Livewire::test(MarketBillingWidget::class)
            ->mountTableAction('recordPayment', $market->id)->assertTableActionDataSet(['ends_at' => '2027-02-10'])
            ->callMountedTableAction()->assertHasNoTableActionErrors()->assertDispatched('market-billing-updated');

        $subscription = $market->subscription()->first();
        $this->assertSame(['active', 'paid', '2027-02-10'], [$subscription->status->value, $subscription->payment_status, $subscription->ends_at->toDateString()]);
        $this->assertTrue($subscription->isValid());
        $this->assertDatabaseHas('activity_logs', ['action' => 'subscription.paid', 'subject_id' => $subscription->id]);
        $this->assertSame(MarketBillingState::Paid, app(MarketBillingService::class)->markets()->sole()->billing_state);

        // The paid period ends by itself, and the market owes the next one.
        $this->travelTo('2027-02-11 09:00:00');
        $this->assertSame([MarketBillingState::Expired, 7000], [($row = app(MarketBillingService::class)->markets()->sole())->billing_state, $row->amount_due]);

        Livewire::test(MarketBillingWidget::class)->callTableAction('recordPayment', $market->id, ['ends_at' => '2027-01-01'])->assertHasTableActionErrors(['ends_at']);
    }

    public function test_the_admin_picks_monthly_or_yearly_and_the_period_starts_on_the_payment_day(): void
    {
        $market = $this->market('late', ['ends_at' => '2026-12-01']);

        Livewire::test(MarketBillingWidget::class)
            ->mountTableAction('recordPayment', $market->id)
            ->assertSee(['شهري — 7,000 د.ع', 'سنوي — 99,000 د.ع'])
            ->setTableActionData(['billing_cycle' => 'yearly'])->assertTableActionDataSet(['ends_at' => '2028-01-10'])
            ->setTableActionData(['billing_cycle' => 'monthly'])->assertTableActionDataSet(['ends_at' => '2027-02-10'])
            ->setTableActionData(['billing_cycle' => 'yearly'])
            ->callMountedTableAction()->assertHasNoTableActionErrors();

        $subscription = $market->subscription()->first();
        $this->assertSame(['yearly', '2027-01-10', '2028-01-10'], [$subscription->billing_cycle->value, $subscription->starts_at->toDateString(), $subscription->ends_at->toDateString()]);

        $log = DB::table('activity_logs')->where('action', 'subscription.paid')->sole();
        $this->assertStringContainsString('99000', json_encode($log));
    }

    public function test_a_date_typed_by_hand_is_the_one_saved(): void
    {
        $market = $this->market('late', ['ends_at' => '2026-12-01']);

        Livewire::test(MarketBillingWidget::class)
            ->mountTableAction('recordPayment', $market->id)
            ->setTableActionData(['billing_cycle' => 'yearly'])->assertTableActionDataSet(['ends_at' => '2028-01-10'])
            ->setTableActionData(['ends_at' => '2028-03-15'])
            ->callMountedTableAction()->assertHasNoTableActionErrors();

        $subscription = $market->subscription()->first();
        $this->assertSame(['yearly', '2028-03-15'], [$subscription->billing_cycle->value, $subscription->ends_at->toDateString()]);
    }

    public function test_the_admin_is_warned_when_the_new_date_is_earlier_than_the_current_one(): void
    {
        $market = $this->market('long', ['ends_at' => '2027-12-26']);

        Livewire::test(MarketBillingWidget::class)
            ->mountTableAction('recordPayment', $market->id)->assertSee('الاشتراك الحالي ينتهي في 2027-12-26')
            ->setTableActionData(['billing_cycle' => 'yearly'])->assertDontSee('الاشتراك الحالي ينتهي في 2027-12-26')
            ->setTableActionData(['billing_cycle' => 'weekly'])->callMountedTableAction()->assertHasTableActionErrors(['billing_cycle']);
    }

    private function market(string $slug, array $subscription = [], array $data = []): Tenant
    {
        $market = Tenant::create([...['name' => $slug, 'slug' => $slug, 'status' => 'active'], ...$data]);
        $this->subscribe($market, $subscription);

        return $market;
    }

    private function subscribe(Tenant $market, array $data): void
    {
        Subscription::create([
            'tenant_id' => $market->id, 'plan_id' => $this->plan->id, 'status' => 'active', 'billing_cycle' => 'monthly', 'payment_status' => 'pending',
            'starts_at' => '2027-01-01', 'ends_at' => '2027-02-01', ...$data,
        ]);
    }
}
