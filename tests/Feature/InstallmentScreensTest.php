<?php

namespace Tests\Feature;

use App\Enums\ContractStatus;
use App\Enums\PaymentStatus;
use App\Livewire\Tenant\Contracts\Create;
use App\Livewire\Tenant\Contracts\Index;
use App\Livewire\Tenant\Contracts\Show;
use App\Livewire\Tenant\Customers\Show as CustomerShow;
use App\Livewire\Tenant\Installments\Due;
use App\Models\Customer;
use App\Models\InstallmentContract;
use App\Models\Payment;
use App\Models\Tenant;
use App\Models\User;
use App\Services\DebtLedgerService;
use App\Services\InstallmentContractService;
use App\Services\InstallmentPaymentService;
use App\Services\UserAccountService;
use App\Support\TenantManager;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Livewire\Livewire;
use Tests\TestCase;

class InstallmentScreensTest extends TestCase
{
    private Tenant $market;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        // TestCase guarantees an in-memory database: every test starts empty and nothing is ever dropped.
        $this->artisan('migrate');
        $this->withoutVite();
        $this->travelTo('2027-01-01 10:00:00');

        $this->market = $this->makeMarket('market-a');
        $this->customer = $this->makeCustomer($this->market, 'Ali', '07701234567');
        $this->actingAs($this->makeOwner($this->market, '07700000001'));
    }

    public function test_every_page_opens(): void
    {
        $this->purchase(5000);
        $contract = $this->contract();
        $payment = app(InstallmentPaymentService::class)->pay($contract, 100000);
        $legacy = app(InstallmentPaymentService::class)->payLegacy($this->customer, 1000);

        foreach ([
            'customers', "customers/{$this->customer->id}", "customers/{$this->customer->id}/statement/print",
            'contracts', 'contracts/create', "contracts/create?customer={$this->customer->id}", "contracts/{$contract->id}",
            'installments', 'installments?tab=week', 'installments?tab=overdue', 'installments?tab=bogus', 'payments', 'payments/create',
        ] as $page) {
            $this->get("/app/market-a/{$page}")->assertOk();
        }

        $this->get("/app/market-a/contracts/{$contract->id}/print")->assertOk()
            ->assertSee([$contract->contract_number, '83,250', '84,250', '2027-12-31'])
            ->assertSeeInOrder(['المبلغ المتبقي', '900,000', 'المتبقي', '16,750', '66,500']);
        $this->get("/app/market-a/payments/{$payment->id}/receipt")->assertOk()
            ->assertSee([$payment->payment_number, '100,000', '16,750', '905,000']);
        $this->get("/app/market-a/payments/{$legacy->id}/receipt")->assertOk()->assertSee('الرصيد السابق');
    }

    public function test_contract_is_created_from_the_form_with_a_live_preview(): void
    {
        $form = $this->filledForm();
        $form->assertSee(['83,250', '84,250', '1,200,000'])->assertSet('items.0.unit_price', 1000000);
        $form->call('save')->assertHasNoErrors()->assertRedirect();

        $contract = InstallmentContract::sole();
        $this->assertSame([1200000, 1000000, 12], [$contract->total_price, $contract->financed_amount, $contract->installments()->count()]);
        $this->assertSame('Kafeel', $contract->guarantor_name);
        $this->assertSame(1000000, $this->customer->fresh()->balance);
    }

    public function test_contract_is_created_from_a_chosen_installment_amount(): void
    {
        $form = $this->filledForm()->set('plan_by', 'amount')->assertSee('اكتب مبلغ القسط');
        $form->call('save')->assertHasErrors('installment_amount');
        $form->set('installment_amount', '10000')->assertSee('أقل مبلغ ممكن للقسط هو 16,750')
            ->call('save')->assertHasErrors('installment_amount');
        $this->assertSame(0, InstallmentContract::count());

        $form->set('installment_amount', '70000')->assertSee(['عدد الأشهر', '20,000'])
            ->call('save')->assertHasNoErrors()->assertRedirect();

        $contract = InstallmentContract::sole();
        $this->assertSame(15, $contract->installments_count);
        $this->assertSame([...array_fill(0, 14, 70000), 20000], $contract->installments()->orderBy('number')->pluck('amount')->all());
        $this->assertSame(1000000, $this->customer->fresh()->balance);
    }

    public function test_sending_the_same_form_twice_saves_one_contract(): void
    {
        $this->filledForm()->call('save')->call('save');

        $this->assertSame(1, InstallmentContract::count());
    }

    public function test_a_rejected_form_can_be_corrected_and_saved(): void
    {
        $form = $this->filledForm()->set('down_payment', '1200000')->assertSee('المقدمة يجب أن تكون أقل');
        $form->call('save')->assertHasErrors('down_payment');
        $this->assertSame(0, InstallmentContract::count());

        $form->set('down_payment', '200000')->call('save')->assertHasNoErrors();
        $this->assertSame(1, InstallmentContract::count());
    }

    public function test_the_form_survives_broken_values(): void
    {
        foreach (['down_payment' => 'x', 'installments_count' => '', 'first_due_date' => 'bad', 'contract_date' => '', 'markup_value' => '-5', 'markup_type' => 'x', 'frequency' => 'x', 'plan_by' => 'x'] as $field => $value) {
            $this->filledForm()->set($field, $value)->assertOk()->call('save')->assertHasErrors();
        }

        Livewire::test(Create::class, ['tenant' => $this->market])->call('save')
            ->assertHasErrors(['customer_id', 'items'])->assertSee(['أضف مادة واحدة على الأقل.', 'حقل العميل مطلوب.']);
        $this->assertSame(0, InstallmentContract::count());
    }

    public function test_a_customer_of_another_market_cannot_be_chosen(): void
    {
        $foreign = $this->makeCustomer($this->makeMarket('market-b'), 'Foreign');

        $this->filledForm()->set('customer_id', (string) $foreign->id)->call('save')->assertHasErrors('customer_id');
    }

    public function test_paying_from_the_contract_page_suggests_the_next_installment(): void
    {
        $contract = $this->contract();
        $page = $this->contractPage($contract)->assertSet('amount', '83250');

        $page->set('amount', '100000')->call('pay')->assertHasNoErrors()->assertSet('amount', '66500');
        $page->set('amount', '900001')->call('pay')->assertHasErrors('amount');
        $page->set('amount', '900000')->call('pay')->assertHasNoErrors()->assertSet('amount', '');

        $this->assertSame(ContractStatus::Completed, $contract->fresh()->status);
    }

    public function test_payments_can_be_cancelled_from_the_contract_page(): void
    {
        $contract = $this->contract();
        $payment = app(InstallmentPaymentService::class)->pay($contract, 83250);
        $page = $this->contractPage($contract)->assertSet('amount', '83250');

        $page->call('cancelPayment', $payment->id)->assertOk();
        $this->assertSame(PaymentStatus::Cancelled, $payment->fresh()->status);

        $page->call('cancelPayment', $contract->payments()->oldest('id')->first()->id)->assertOk();
        $this->assertSame(1000000, $this->customer->fresh()->balance);
    }

    public function test_a_payment_of_another_contract_cannot_be_cancelled_here(): void
    {
        $other = app(InstallmentPaymentService::class)->pay($this->contract(), 1000);

        $this->expectException(ModelNotFoundException::class);
        $this->contractPage($this->contract())->call('cancelPayment', $other->id);
    }

    public function test_contract_can_be_cancelled_in_both_modes(): void
    {
        foreach (['keep' => PaymentStatus::Completed, 'reverse' => PaymentStatus::Cancelled] as $mode => $expected) {
            $contract = $this->contract();
            $page = $this->contractPage($contract)->call('openCancelForm');
            $page->call('cancelContract')->assertHasErrors('reason');
            $page->set('reason', 'x')->set('cancel_mode', $mode)->call('cancelContract')->assertHasNoErrors()->assertSee('عقد ملغي');

            $this->assertSame(ContractStatus::Cancelled, $contract->fresh()->status);
            $this->assertSame($expected, $contract->payments()->sole()->status);
            $this->assertSame(0, $this->customer->fresh()->balance);
        }
    }

    public function test_guarantor_can_be_edited(): void
    {
        $contract = $this->contract();
        $this->contractPage($contract)->call('openDetailsForm')->set('guarantor_name', 'New')->call('saveDetails')->assertHasNoErrors();

        $this->assertSame('New', $contract->fresh()->guarantor_name);
    }

    public function test_due_tabs_search_and_reminder(): void
    {
        $this->contract(['first_due_date' => '2027-01-31']);
        $noPhone = $this->makeCustomer($this->market, 'Hasan');
        $this->contract(['first_due_date' => '2027-02-02'], $noPhone);

        $this->travelTo('2027-01-31 23:00:00');
        $names = fn (string $tab, string $search = '') => Livewire::test(Due::class, ['tenant' => $this->market])
            ->set('tab', $tab)->set('search', $search)->viewData('installments')->pluck('customer.name')->all();
        $this->assertSame(['Ali'], $names('today'));
        $this->assertSame(['Ali', 'Hasan'], $names('week'));
        $this->assertSame(['Hasan'], $names('week', 'has'));
        $this->assertSame(['Ali'], $names('week', '0770123'));
        $this->assertSame([], $names('overdue'));

        Livewire::test(Due::class, ['tenant' => $this->market])
            ->assertSeeHtml('https://wa.me/9647701234567?text=')
            ->assertSeeHtml(rawurlencode('83,250'))
            ->assertSeeHtml(rawurlencode('2027-01-31'));

        $this->travelTo('2027-02-01 00:00:01');
        $this->assertSame(['Ali'], $names('overdue'));
        $this->assertSame([], $names('today'));
    }

    public function test_customer_page_summary(): void
    {
        $this->contract();
        $page = fn () => Livewire::test(CustomerShow::class, ['tenant' => $this->market, 'customer' => $this->customer]);

        $page()->assertViewHas('overdueAmount', 0)->assertDontSee('تسديد الرصيد السابق')->assertSee('عقد أقساط جديد');

        $this->purchase(5000);
        $this->travelTo('2027-02-01');
        $page()->assertViewHas('overdueAmount', 83250)
            ->assertViewHas('nextInstallment', fn ($next) => $next->number === 2)
            ->assertSee('تسديد الرصيد السابق');
    }

    public function test_contracts_list_can_be_filtered(): void
    {
        $first = $this->contract();
        $second = $this->contract(customer: $this->makeCustomer($this->market, 'Hasan'));
        app(InstallmentContractService::class)->cancel($first, 'x');
        $ids = fn (array $filters) => Livewire::test(Index::class, ['tenant' => $this->market])
            ->set($filters)->viewData('contracts')->pluck('id')->all();

        $this->assertSame([$second->id, $first->id], $ids(['search' => '']));
        $this->assertSame([$first->id], $ids(['status' => 'cancelled']));
        $this->assertSame([$second->id], $ids(['search' => 'has']));
        $this->assertSame([], $ids(['search' => 'has', 'status' => 'cancelled']));
        $this->assertSame([$first->id], $ids(['search' => $first->contract_number]));
    }

    public function test_another_market_cannot_reach_contracts_or_receipts(): void
    {
        $contract = $this->contract();
        $payment = $contract->payments()->sole();
        $other = $this->makeMarket('market-b');

        $this->actingAs($this->makeOwner($other, '07700000002'));

        foreach (["contracts/{$contract->id}", "contracts/{$contract->id}/print", "payments/{$payment->id}/receipt"] as $page) {
            foreach (['market-a' => 403, 'market-b' => 404] as $slug => $status) {
                app()->forgetInstance(TenantManager::class);
                $this->assertContains($this->get("/app/{$slug}/{$page}")->status(), [$status, 403, 404, 302]);
                $this->get("/app/{$slug}/{$page}")->assertDontSee($contract->contract_number);
            }
        }

        app(TenantManager::class)->set($other);
        $this->assertSame([], Livewire::test(Index::class, ['tenant' => $other])->viewData('contracts')->all());
        $this->assertSame([], Livewire::test(Due::class, ['tenant' => $other])->set('tab', 'week')->viewData('installments')->all());
    }

    public function test_actions_are_authorized_after_the_page_was_opened(): void
    {
        $contract = $this->contract();
        $foreignOwner = $this->makeOwner($this->makeMarket('market-b'), '07700000002');

        foreach (['pay', 'cancelContract', 'openCancelForm', 'openDetailsForm', 'saveDetails'] as $action) {
            $this->actingAs($this->market->users()->firstOrFail());
            $page = $this->contractPage($contract)->set('reason', 'x');
            $this->actingAs($foreignOwner);

            try {
                $page->call($action)->assertForbidden();
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertTrue($contract->fresh()->isActive());
        $this->assertSame(1, Payment::withoutGlobalScopes()->count());
    }

    private function filledForm()
    {
        return Livewire::test(Create::class, ['tenant' => $this->market])
            ->set('customer_id', (string) $this->customer->id)
            ->set('description', 'TV')->set('unit_price', '1000000')->call('addItem')->assertHasNoErrors()
            ->set('markup_type', 'percent')->set('markup_value', '20')
            ->set('down_payment', '200000')
            ->set('plan_by', 'count')
            ->set('first_due_date', '2027-01-31')
            ->set('guarantor_name', 'Kafeel');
    }

    private function contractPage(InstallmentContract $contract)
    {
        return Livewire::test(Show::class, ['tenant' => $this->market, 'contract' => $contract]);
    }

    private function makeMarket(string $slug): Tenant
    {
        return Tenant::create(['name' => $slug, 'slug' => $slug, 'status' => 'active']);
    }

    private function makeOwner(Tenant $market, string $phone): User
    {
        return app(UserAccountService::class)->createMarketOwner($market, ['name' => 'Owner', 'phone' => $phone], 'owner-pass', false);
    }

    private function makeCustomer(Tenant $market, string $name, ?string $phone = null): Customer
    {
        return Customer::withoutGlobalScopes()->create(['tenant_id' => $market->id, 'name' => $name, 'phone' => $phone, 'status' => 'active']);
    }

    private function contract(array $overrides = [], ?Customer $customer = null): InstallmentContract
    {
        $customer ??= $this->customer;

        return app(InstallmentContractService::class)->create([
            'tenant_id' => $customer->tenant_id,
            'customer_id' => $customer->id,
            'items' => [['description' => 'TV', 'quantity' => 1, 'unit_price' => 1000000]],
            'markup_type' => 'percent',
            'markup_value' => 20,
            'down_payment' => 200000,
            'installments_count' => 12,
            'contract_date' => '2027-01-01',
            'first_due_date' => '2027-01-31',
            ...$overrides,
        ]);
    }

    private function purchase(int $amount): void
    {
        app(DebtLedgerService::class)->addPurchase([
            'tenant_id' => $this->market->id, 'customer_id' => $this->customer->id, 'description' => 'old',
            'quantity' => 1, 'unit_price' => $amount, 'transaction_date' => today(),
        ]);
    }
}
