<?php

namespace Tests\Feature;

use App\Enums\TenantStatus;
use App\Filament\Admin\Resources\PlanResource\Pages\EditPlan;
use App\Filament\Admin\Resources\TenantResource;
use App\Filament\Admin\Resources\TenantResource\Pages\ViewTenant;
use App\Filament\Admin\Resources\TenantResource\RelationManagers\CustomersRelationManager;
use App\Filament\Admin\Widgets\PlatformActivityChartWidget;
use App\Filament\Admin\Widgets\PlatformStatsWidget;
use App\Filament\Admin\Widgets\TopMarketsByRemainingWidget;
use App\Livewire\Portal\Contracts\Show as PortalContract;
use App\Livewire\Portal\Dashboard as PortalDashboard;
use App\Livewire\Portal\Statement as PortalStatement;
use App\Models\Customer;
use App\Models\InstallmentContract;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Services\DebtLedgerService;
use App\Services\InstallmentContractService;
use App\Services\InstallmentPaymentService;
use App\Services\PlatformStatsService;
use App\Services\UserAccountService;
use App\Support\TenantManager;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Tests\TestCase;

class PortalAdminApiTest extends TestCase
{
    private Tenant $market;

    private User $owner;

    private Customer $ali;

    private Customer $hasan;

    protected function setUp(): void
    {
        parent::setUp();

        // TestCase guarantees an in-memory database: every test starts empty and nothing is ever dropped.
        $this->artisan('migrate');
        $this->withoutVite();
        $this->travelTo('2027-03-31 10:00:00');

        $this->market = $this->makeMarket('market-a');
        $this->owner = $this->makeOwner($this->market, '07700000001');
        $this->ali = $this->makeCustomer($this->market, 'Ali', '07701234567');
        $this->hasan = $this->makeCustomer($this->market, 'Hasan', '07707654321');
    }

    public function test_portal_shows_the_customers_own_figures(): void
    {
        // Due 31-01 (400 paid), 28-02 and 31-03 (today).
        $contract = $this->contract($this->ali, 3000, 3, '2027-01-31');
        app(InstallmentPaymentService::class)->pay($contract, 400);
        app(DebtLedgerService::class)->addPurchase([
            'tenant_id' => $this->market->id, 'customer_id' => $this->ali->id, 'description' => 'old',
            'quantity' => 1, 'unit_price' => 700, 'transaction_date' => today(),
        ]);
        $hidden = $this->contract($this->hasan, 9000, 1, '2027-04-01');
        $this->signIn($this->ali);

        $page = Livewire::test(PortalDashboard::class, ['tenant' => $this->market])->assertOk()
            ->assertSee(['3,300 د.ع', $contract->contract_number])->assertDontSee($hidden->contract_number);
        $this->assertSame(700, $page->viewData('legacyBalance'));
        $this->assertSame([1600, 2], [$page->viewData('overdueAmount'), $page->viewData('overdueCount')]);
        $this->assertSame('2027-03-31', $page->viewData('nextInstallment')->due_date->toDateString());

        Livewire::test(PortalStatement::class, ['tenant' => $this->market])->assertOk()->assertSee('3,300 د.ع');
        foreach (['dashboard', 'statement', 'statement/print', "contracts/{$contract->id}"] as $path) {
            $this->get("/portal/market-a/{$path}")->assertOk();
        }
    }

    public function test_portal_opens_for_a_customer_without_contracts(): void
    {
        $this->signIn($this->ali);

        $this->get('/portal/market-a/dashboard')->assertOk()->assertSee('لا توجد عقود');
        $this->get('/portal/market-a/statement')->assertOk();
    }

    public function test_private_market_notes_are_not_shown_to_the_customer(): void
    {
        $contract = $this->contract($this->ali, 3000, 3, '2027-04-30', ['guarantor_name' => 'KAFEEL', 'notes' => 'PRIVATE-NOTE']);
        app(InstallmentContractService::class)->cancel($contract, 'PRIVATE-REASON');
        $this->signIn($this->ali);

        $this->get("/portal/market-a/contracts/{$contract->id}")->assertOk()
            ->assertSee('ملغي')->assertDontSee(['KAFEEL', 'PRIVATE-NOTE', 'PRIVATE-REASON']);
    }

    public function test_a_customer_cannot_open_anothers_contract(): void
    {
        $own = $this->contract($this->ali, 3000, 3, '2027-04-30');
        $neighbour = $this->contract($this->hasan, 3000, 3, '2027-04-30');
        $other = $this->makeMarket('market-b');
        $foreign = $this->contract($this->makeCustomer($other, 'Sara', '07709999999'), 3000, 3, '2027-04-30');
        $this->signIn($this->ali);

        $this->get("/portal/market-a/contracts/{$neighbour->id}")->assertForbidden();
        $this->newProcess();
        $this->get("/portal/market-a/contracts/{$foreign->id}")->assertNotFound();
        $this->newProcess();
        $this->get("/portal/market-b/contracts/{$foreign->id}")->assertForbidden();
        $this->newProcess();
        $this->assertNotSame(200, $this->get("/app/market-a/contracts/{$own->id}")->status());

        app(TenantManager::class)->set($this->market);
        $this->expectExceptionMessage('Cannot update locked property');
        Livewire::test(PortalContract::class, ['tenant' => $this->market, 'contract' => $own])->set('contractId', $neighbour->id);
    }

    public function test_platform_figures_cover_all_markets(): void
    {
        $this->platformScenario();
        $stats = app(PlatformStatsService::class)->stats();

        $this->assertSame([
            'total_customers' => 3, 'customers_with_balance' => 2, 'new_customers_month' => 3,
            'total_remaining' => 2000 + 5000, 'overdue_amount' => 1000 + 5000, 'overdue_count' => 2, 'active_contracts' => 2,
            'collections_today' => 1000, 'collections_month' => 1000,
        ], array_intersect_key($stats, array_flip([
            'total_customers', 'customers_with_balance', 'new_customers_month', 'total_remaining', 'overdue_amount',
            'overdue_count', 'active_contracts', 'collections_today', 'collections_month',
        ])));
        $this->assertSame([2, 2, 2], [$stats['total_markets'], $stats['new_this_month'], $stats['new_today']]);

        $activity = app(PlatformStatsService::class)->monthlyActivity();
        // The cancelled contract is left out.
        $this->assertSame([0, 0, 0, 3000, 5000, 0], $activity['contracts']);
        $this->assertSame([0, 0, 0, 0, 0, 1000], $activity['collections']);
    }

    public function test_clearing_the_cache_refreshes_the_figures(): void
    {
        $service = app(PlatformStatsService::class);
        $this->assertSame(0, $service->stats()['active_contracts']);
        $service->monthlyActivity();
        $this->contract($this->ali, 3000, 3, '2027-04-30');
        $this->assertSame(0, $service->stats()['active_contracts']);

        PlatformStatsService::forgetCache();

        $this->assertSame(1, $service->stats()['active_contracts']);
        $this->assertSame(3000, array_sum($service->monthlyActivity()['contracts']));
    }

    public function test_admin_pages_open(): void
    {
        $this->platformScenario();
        $admin = User::query()->create([
            'name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'admin-pass', 'is_super_admin' => true, 'is_active' => true,
        ]);
        $this->actingAs($admin);

        $this->get('/admin')->assertOk();
        Livewire::test(PlatformStatsWidget::class)->assertOk()->assertSee(['إجمالي المتبقي', '7,000 د.ع', '6,000 د.ع']);
        Livewire::test(PlatformActivityChartWidget::class)->assertOk()->assertSee('العقود والتحصيلات');
        Livewire::test(TopMarketsByRemainingWidget::class)->assertOk()
            ->assertCanSeeTableRecords(Tenant::query()->orderByDesc('id')->get(), inOrder: true)
            ->assertSee(['5,000 د.ع', '2,000 د.ع', '1,000 د.ع']);
        Livewire::test(CustomersRelationManager::class, ['ownerRecord' => $this->market, 'pageClass' => ViewTenant::class])
            ->assertOk()->assertSee(['Ali', 'المتبقي']);
        $this->get(TenantResource::getUrl('view', ['record' => $this->market], panel: 'admin'))->assertOk();
    }

    public function test_plan_prices_are_typed_with_commas_and_saved_as_numbers(): void
    {
        $this->actingAs(User::query()->create([
            'name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'admin-pass', 'is_super_admin' => true, 'is_active' => true,
        ]));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $plan = Plan::query()->create(['name' => 'P', 'slug' => 'p-commas', 'price_monthly' => 25000, 'price_yearly' => 1250.5, 'is_active' => true]);

        Livewire::test(EditPlan::class, ['record' => $plan->getRouteKey()])
            ->assertFormSet(['price_monthly' => '25,000', 'price_yearly' => '1,250.50'])
            ->fillForm(['price_monthly' => '50,000'])
            ->call('save')->assertHasNoFormErrors();

        $this->assertSame(['50000.00', '1250.50'], [$plan->fresh()->price_monthly, $plan->fresh()->price_yearly]);
        $this->get('/admin/plans')->assertOk()->assertSee('50,000 د.ع')->assertDontSee(['SAR', 'ر.س']);
        $this->get('/admin/plans/create')->assertOk()->assertSee('د.ع')->assertDontSee('ر.س');
    }

    public function test_api_contract_lifecycle(): void
    {
        $this->actingAs($this->owner, 'sanctum');

        $created = $this->postJson('/api/v1/market-a/contracts', $this->payload(['total_price' => 1, 'tenant_id' => 99]))
            ->assertCreated()
            ->assertJsonPath('data.total_price', 1200000)
            ->assertJsonPath('data.remaining', 1000000)
            ->assertJsonPath('data.installments_count', 12)
            ->assertJsonCount(12, 'data.installments')
            ->assertJsonPath('data.installments.0.due_date', '2027-04-30')
            ->assertJsonPath('data.items.0.description', 'TV')
            ->json('data');
        $this->assertSame('card', Payment::query()->sole()->getRawOriginal('method'));
        $url = "/api/v1/market-a/contracts/{$created['id']}";

        $this->postJson('/api/v1/market-a/payments', ['customer_id' => $this->ali->id, 'contract_id' => $created['id'], 'amount' => 100000, 'method' => 'cash'])->assertCreated();
        $this->getJson($url)->assertOk()->assertJsonPath('data.remaining', 900000)->assertJsonPath('data.installments.0.status', 'paid');
        $this->getJson('/api/v1/market-a/contracts')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.remaining', 900000)->assertJsonMissingPath('data.0.installments');

        $this->postJson("{$url}/cancel")->assertJsonValidationErrorFor('reason');
        $this->postJson("{$url}/cancel", ['reason' => 'x'])->assertOk()->assertJsonPath('data.status', 'cancelled')->assertJsonPath('data.remaining', 0);
        $this->postJson("{$url}/cancel", ['reason' => 'x'])->assertUnprocessable();
        $this->assertSame(0, $this->ali->fresh()->balance);
        $this->assertSame(2, Payment::query()->where('status', 'completed')->count());
    }

    public function test_api_can_cancel_a_mistaken_contract_with_its_payments(): void
    {
        $this->actingAs($this->owner, 'sanctum');
        $id = $this->postJson('/api/v1/market-a/contracts', $this->payload())->json('data.id');

        $this->postJson("/api/v1/market-a/contracts/{$id}/cancel", ['reason' => 'x', 'reverse_payments' => true])->assertOk();

        $this->assertSame(0, Payment::query()->where('status', 'completed')->count());
    }

    public function test_api_rejects_invalid_contracts(): void
    {
        $this->actingAs($this->owner, 'sanctum');
        $foreign = $this->makeCustomer($this->makeMarket('market-b'), 'Sara', '07709999999');

        foreach ([
            'customer_id' => $foreign->id,
            'items' => 'x',
            'markup_type' => ['percent'],
            'markup_value' => -5,
            'installments_count' => 0,
            'down_payment' => 5000000,
            'down_payment_method' => 'bogus',
            'first_due_date' => '2020-01-01',
            'frequency' => 'daily',
        ] as $field => $value) {
            $this->postJson('/api/v1/market-a/contracts', $this->payload([$field => $value]))->assertUnprocessable()->assertJsonValidationErrorFor($field);
        }

        $this->assertSame(0, InstallmentContract::withoutGlobalScopes()->count());
    }

    public function test_api_contracts_stay_inside_the_market(): void
    {
        $contract = $this->contract($this->ali, 3000, 3, '2027-04-30');
        $this->actingAs($this->makeOwner($this->makeMarket('market-b'), '07700000002'), 'sanctum');

        $this->getJson('/api/v1/market-b/contracts')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/market-a/contracts')->assertForbidden();
        foreach (['market-a' => [403, 404], 'market-b' => [404]] as $slug => $statuses) {
            $this->newProcess();
            $this->assertContains($this->getJson("/api/v1/{$slug}/contracts/{$contract->id}")->status(), $statuses);
            $this->newProcess();
            $this->assertContains($this->postJson("/api/v1/{$slug}/contracts/{$contract->id}/cancel", ['reason' => 'x'])->status(), $statuses);
        }

        $this->newProcess();
        $this->actingAs($this->login($this->ali), 'sanctum')->getJson('/api/v1/market-a/contracts')->assertForbidden();
        $this->newProcess();
        $this->assertTrue($contract->fresh()->isActive());

        $this->market->update(['status' => TenantStatus::Suspended]);
        $this->newProcess();
        $this->actingAs($this->owner, 'sanctum')->postJson('/api/v1/market-a/contracts', $this->payload())->assertForbidden();
    }

    /** Market A: 3000 in 3 from 28-02, the first paid today and the second overdue, and a cancelled one. Market B: 5000 overdue. One account is overpaid. */
    private function platformScenario(): void
    {
        $contract = $this->contract($this->ali, 3000, 3, '2027-02-28', ['contract_date' => '2027-01-15']);
        app(InstallmentPaymentService::class)->pay($contract, 1000);
        $cancelled = $this->contract($this->ali, 9000, 3, '2027-04-30');
        app(InstallmentContractService::class)->cancel($cancelled, 'x');
        Customer::withoutGlobalScopes()->whereKey($this->hasan->id)->update(['balance' => -800002]);

        $other = $this->makeMarket('market-b');
        $this->contract($this->makeCustomer($other, 'Sara', '07709999999'), 5000, 1, '2027-02-20', ['contract_date' => '2027-02-10']);
        $this->newProcess();
    }

    private function payload(array $overrides = []): array
    {
        return [
            'customer_id' => $this->ali->id,
            'contract_date' => '2027-03-31',
            'items' => [['description' => 'TV', 'quantity' => 1, 'unit_price' => 1000000]],
            'markup_type' => 'percent',
            'markup_value' => 20,
            'down_payment' => 200000,
            'down_payment_method' => 'card',
            'installments_count' => 12,
            'frequency' => 'monthly',
            'first_due_date' => '2027-04-30',
            ...$overrides,
        ];
    }

    private function contract(Customer $customer, int $price, int $count, string $firstDueDate, array $overrides = []): InstallmentContract
    {
        return app(InstallmentContractService::class)->create([
            'tenant_id' => $customer->tenant_id,
            'customer_id' => $customer->id,
            'items' => [['description' => 'TV', 'quantity' => 1, 'unit_price' => $price]],
            'installments_count' => $count,
            'contract_date' => min($firstDueDate, '2027-03-31'),
            'first_due_date' => $firstDueDate,
            ...$overrides,
        ]);
    }

    private function signIn(Customer $customer): void
    {
        $this->actingAs($this->login($customer));
        app(TenantManager::class)->set($customer->tenant);
    }

    private function login(Customer $customer): User
    {
        return app(UserAccountService::class)->createCustomerUser($customer, 'customer-pass', false);
    }

    private function newProcess(): void
    {
        app()->forgetInstance(TenantManager::class);
    }

    private function makeMarket(string $slug): Tenant
    {
        return Tenant::create(['name' => $slug, 'slug' => $slug, 'status' => 'active']);
    }

    private function makeOwner(Tenant $market, string $phone): User
    {
        return app(UserAccountService::class)->createMarketOwner($market, ['name' => 'Owner', 'phone' => $phone], 'owner-pass', false);
    }

    private function makeCustomer(Tenant $market, string $name, string $phone): Customer
    {
        return Customer::create(['tenant_id' => $market->id, 'name' => $name, 'phone' => $phone, 'status' => 'active']);
    }
}
