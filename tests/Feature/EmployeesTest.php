<?php

namespace Tests\Feature;

use App\Filament\Admin\Resources\TenantResource\Pages\ViewTenant;
use App\Livewire\Tenant\Auth\GlobalLogin;
use App\Livewire\Tenant\Contracts\Create as CreateContract;
use App\Livewire\Tenant\Contracts\Show as ShowContract;
use App\Livewire\Tenant\Customers\Form;
use App\Livewire\Tenant\Customers\Index as CustomersIndex;
use App\Livewire\Tenant\Customers\Show as ShowCustomer;
use App\Livewire\Tenant\Dashboard;
use App\Livewire\Tenant\Employees;
use App\Models\Customer;
use App\Models\InstallmentContract;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Services\InstallmentContractService;
use App\Services\UserAccountService;
use App\Support\TenantManager;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class EmployeesTest extends TestCase
{
    private Tenant $market;

    private User $owner;

    private Customer $customer;

    private InstallmentContract $contract;

    protected function setUp(): void
    {
        parent::setUp();

        // TestCase guarantees an in-memory database: every test starts empty and nothing is ever dropped.
        $this->artisan('migrate');
        $this->withoutVite();

        $accounts = app(UserAccountService::class);
        $this->market = Tenant::create(['name' => 'A', 'slug' => 'market-a', 'status' => 'active']);
        $this->owner = $accounts->createMarketOwner($this->market, ['name' => 'المالك', 'phone' => '07700000001'], 'owner-pass', false);
        $this->customer = Customer::create(['tenant_id' => $this->market->id, 'name' => 'زبون', 'phone' => '07700000009', 'status' => 'active']);
        $accounts->createCustomerUser($this->customer, 'customer-pass', false);

        $this->actingAs($this->owner);
        app(TenantManager::class)->set($this->market);
        $this->contract = app(InstallmentContractService::class)->create([
            'tenant_id' => $this->market->id, 'customer_id' => $this->customer->id,
            'items' => [['description' => 'TV', 'quantity' => 1, 'unit_price' => 100000]],
            'installments_count' => 4, 'contract_date' => today()->toDateString(), 'first_due_date' => today()->addMonth()->toDateString(),
        ]);
    }

    public function test_owner_adds_an_employee_who_logs_in_and_must_choose_a_password(): void
    {
        $this->get('/app/market-a/employees')->assertOk()->assertSee('إضافة موظف');

        $page = $this->page()->set('name', 'سارة')->set('phone', '0770 000 0002')->call('add')->assertHasNoErrors()->assertSet('name', '');
        $password = $page->get('newPassword');
        $page->assertSee([$password, 'سارة', '07700000002']);

        $employee = User::query()->where('phone', '07700000002')->sole();
        $this->assertTrue($employee->isEmployee() && $employee->tenant_id === $this->market->id && $employee->must_change_password);
        $this->assertDatabaseHas('activity_logs', ['action' => 'employee.created', 'user_id' => $this->owner->id, 'subject_id' => $employee->id]);

        foreach (['07700000001', '07700000002', '07700000009'] as $taken) {
            $this->page()->set('name', 'x')->set('phone', $taken)->call('add')->assertHasErrors('phone');
        }
        $this->page()->set('name', '')->set('phone', 'abc')->call('add')->assertHasErrors(['name', 'phone']);

        auth()->logout();
        Livewire::test(GlobalLogin::class)->set('phone', '07700000002')->set('password', $password)->call('login')
            ->assertRedirect(route('tenant.dashboard', ['tenant' => 'market-a']));
        $this->get('/app/market-a/dashboard')->assertRedirect(route('tenant.password', ['tenant' => 'market-a']));
    }

    public function test_employee_does_the_daily_work_and_it_is_recorded_under_their_name(): void
    {
        $employee = $this->actAsEmployee();

        foreach (['dashboard', 'customers', 'customers/create', "customers/{$this->customer->id}", 'contracts', 'contracts/create', "contracts/{$this->contract->id}",
            "contracts/{$this->contract->id}/print", 'installments', 'payments', 'payments/create', "customers/{$this->customer->id}/statement/print", 'password/change'] as $url) {
            $this->get("/app/market-a/$url")->assertOk();
        }

        Livewire::test(Form::class, ['tenant' => $this->market, 'customer' => null])->set('name', 'جديد')->set('phone', '07700000077')->call('save')->assertHasNoErrors();
        $this->assertDatabaseHas('customers', ['phone' => '07700000077', 'tenant_id' => $this->market->id]);
        Livewire::test(CreateContract::class, ['tenant' => $this->market])->assertOk();

        $this->contractPage()->set('amount', '25000')->call('pay')->assertHasNoErrors()->assertSee('سجّلها سارة');
        $payment = $this->contract->payments()->sole();
        $this->assertSame($employee->id, $payment->created_by);
        $this->get("/app/market-a/payments/{$payment->id}/receipt")->assertOk();
        $this->get('/app/market-a/payments')->assertSee('سارة');
    }

    public function test_employee_cannot_do_what_belongs_to_the_owner(): void
    {
        $this->contractPage()->set('amount', '25000')->call('pay')->assertHasNoErrors();
        $payment = $this->contract->payments()->sole();
        $employee = $this->actAsEmployee();

        foreach (['reports', 'reports/due/pdf', 'reports/due/excel', 'settings', 'employees', "customers/{$this->customer->id}/edit"] as $url) {
            $this->get("/app/market-a/$url")->assertForbidden();
        }

        $this->contractPage()->assertDontSee(['إلغاء العقد', 'إلغاء الدفعة', 'تعديل الكفيل']);
        $this->contractPage()->call('cancelPayment', $payment->id)->assertForbidden();
        $this->contractPage()->call('openCancelForm')->assertForbidden();
        $this->contractPage()->set('reason', 'x')->call('cancelContract')->assertForbidden();
        $this->contractPage()->set('notes', 'x')->call('saveDetails')->assertForbidden();
        $this->assertTrue($this->contract->fresh()->isActive());

        $show = fn () => Livewire::test(ShowCustomer::class, ['tenant' => $this->market, 'customer' => $this->customer]);
        $show()->assertDontSee('كلمة مرور جديدة')->call('resetPassword')->assertForbidden();
        $this->assertTrue(Hash::check('customer-pass', $this->customer->user->fresh()->password));
        Livewire::test(CustomersIndex::class, ['tenant' => $this->market])->assertDontSee('تعديل')->call('archive', $this->customer->id)->assertForbidden();

        Livewire::test(Dashboard::class, ['tenant' => $this->market])->assertSee('مستحق اليوم')
            ->assertDontSee(['إجمالي المتبقي', 'تحصيل هذا الشهر', 'التحصيل الشهري']);
        $this->get('/app/market-a/dashboard')->assertDontSee(['التقارير', 'الموظفون', 'الإعدادات']);

        $this->withToken($employee->createToken('t')->plainTextToken)->getJson('/api/v1/market-a/customers')->assertForbidden();
    }

    public function test_owner_still_sees_everything(): void
    {
        $this->get('/app/market-a/dashboard')->assertSee(['إجمالي المتبقي', 'التحصيل الشهري', 'التقارير', 'الموظفون', 'الإعدادات']);
        $this->get('/app/market-a/reports')->assertOk();
        $this->contractPage()->assertSee(['إلغاء العقد', 'تعديل الكفيل']);
        Livewire::test(CustomersIndex::class, ['tenant' => $this->market])->assertSee('تعديل');
    }

    public function test_stopped_employee_is_sent_out_at_once_and_cannot_come_back(): void
    {
        $employee = $this->makeEmployee('07700000002');
        $this->page()->call('setActive', $employee->id, false)->assertSee('موقوف');
        $this->assertFalse($employee->fresh()->is_active);

        $this->actingAs($employee->fresh())->get('/app/market-a/customers')->assertRedirect(route('market.login'))->assertSessionHas('error');
        $this->assertGuest();
        Livewire::test(GlobalLogin::class)->set('phone', '07700000002')->set('password', 'employee-pass')->call('login')
            ->assertHasErrors('phone')->assertSee('راجع صاحب السوق');

        $this->actingAs($this->owner);
        $this->page()->call('setActive', $employee->id, true)->assertHasNoErrors();
        $this->assertTrue($employee->fresh()->is_active);

        $page = $this->page()->call('resetPassword', $employee->id);
        $this->assertTrue(Hash::check($page->get('newPassword'), $employee->fresh()->password) && $employee->fresh()->must_change_password);
    }

    public function test_plan_limit_counts_the_owner_and_active_employees(): void
    {
        $plan = Plan::create(['name' => 'P', 'slug' => 'p', 'price_monthly' => 1, 'price_yearly' => 1, 'max_users' => 2, 'max_customers' => 10, 'is_active' => true]);
        Subscription::create(['tenant_id' => $this->market->id, 'plan_id' => $plan->id, 'status' => 'active', 'billing_cycle' => 'monthly', 'starts_at' => now(), 'ends_at' => now()->addYear()]);
        $this->market = $this->market->fresh();

        $first = $this->makeEmployee('07700000002');
        $this->page()->assertSee('2 من 2')->set('name', 'x')->set('phone', '07700000003')->call('add')->assertHasErrors('limit')->assertSee('وصلت إلى حد المستخدمين');
        $this->assertDatabaseMissing('users', ['phone' => '07700000003']);

        // Stopping one frees a place, and the stopped one cannot return over the limit.
        $this->page()->call('setActive', $first->id, false);
        $this->page()->set('name', 'x')->set('phone', '07700000003')->call('add')->assertHasNoErrors();
        $this->page()->call('setActive', $first->id, true)->assertHasErrors('limit');
        $this->assertFalse($first->fresh()->is_active);
    }

    public function test_owner_cannot_touch_people_of_another_market_or_other_roles(): void
    {
        $other = Tenant::create(['name' => 'B', 'slug' => 'market-b', 'status' => 'active']);
        app(UserAccountService::class)->createEmployee($other, 'غريب', '07700000055');
        $foreign = User::query()->where('phone', '07700000055')->sole();

        $this->page()->assertDontSee('غريب');
        Livewire::test(Employees::class, ['tenant' => $other])->assertForbidden();

        foreach ([$foreign, $this->owner, $this->customer->user] as $user) {
            foreach ([['resetPassword', $user->id], ['setActive', $user->id, false]] as $call) {
                try {
                    $this->page()->call(...$call);
                    $this->fail('Reached user '.$user->id);
                } catch (ModelNotFoundException) {
                    $this->assertTrue($user->fresh()->is_active);
                }
            }
        }
    }

    public function test_admin_sees_the_employees_of_a_market(): void
    {
        $this->makeEmployee('07700000002');
        $this->actingAs(User::create(['name' => 'Admin', 'email' => 'admin@x.test', 'password' => 'x', 'role' => 'super_admin', 'is_super_admin' => true, 'is_active' => true]));

        Livewire::test(ViewTenant::class, ['record' => $this->market->getRouteKey()])->assertOk()->assertSee(['الموظفون', 'سارة', '07700000002']);
    }

    private function makeEmployee(string $phone): User
    {
        app(UserAccountService::class)->createEmployee($this->market, 'سارة', $phone);
        $employee = User::query()->where('phone', $phone)->sole();
        $employee->update(['password' => 'employee-pass', 'must_change_password' => false]);

        return $employee;
    }

    private function actAsEmployee(): User
    {
        $employee = $this->makeEmployee('07700000002');
        $this->actingAs($employee);

        return $employee;
    }

    private function page()
    {
        return Livewire::test(Employees::class, ['tenant' => $this->market]);
    }

    private function contractPage()
    {
        return Livewire::test(ShowContract::class, ['tenant' => $this->market, 'contract' => $this->contract->fresh()]);
    }
}
