<?php

namespace Tests\Feature;

use App\Livewire\Portal\Auth\GlobalLogin;
use App\Livewire\Portal\Markets;
use App\Livewire\Shared\ChangePassword;
use App\Livewire\Tenant\Auth\GlobalLogin as MarketLogin;
use App\Livewire\Tenant\Auth\Login;
use App\Livewire\Tenant\Customers\Form;
use App\Livewire\Tenant\Customers\Show;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Tenant;
use App\Models\User;
use App\Services\CustomerAuthService;
use App\Services\DebtLedgerService;
use App\Services\SettingService;
use App\Services\UserAccountService;
use App\Support\TenantManager;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    private const SHARED_PHONE = '07900000000';

    private Tenant $marketA;

    private Tenant $marketB;

    private User $ownerA;

    private Customer $customerA;

    private Customer $customerB;

    private User $customerUserA;

    private User $customerUserB;

    protected function setUp(): void
    {
        parent::setUp();

        // TestCase guarantees an in-memory database: every test starts empty and nothing is ever dropped.
        $this->artisan('migrate');
        $this->withoutVite();

        $accounts = app(UserAccountService::class);

        $this->marketA = Tenant::create(['name' => 'A', 'slug' => 'market-a', 'status' => 'active']);
        $this->marketB = Tenant::create(['name' => 'B', 'slug' => 'market-b', 'status' => 'active']);
        $this->ownerA = $accounts->createMarketOwner($this->marketA, ['name' => 'Owner A', 'phone' => '07700000001'], 'owner-pass', false);

        $this->customerA = $this->makeCustomer($this->marketA, 'CUSTOMER-AAA');
        $this->customerB = $this->makeCustomer($this->marketB, 'CUSTOMER-BBB');
        $this->customerUserA = $accounts->createCustomerUser($this->customerA, 'password-a', false);
        $this->customerUserB = $accounts->createCustomerUser($this->customerB, 'password-b', false);
    }

    public function test_livewire_updates_stay_inside_the_current_market(): void
    {
        $this->livewireUpdate($this->customersPageSnapshot(), updates: ['search' => 'CUSTOMER'])
            ->assertOk()
            ->assertSee('CUSTOMER-AAA')
            ->assertDontSee('CUSTOMER-BBB');
    }

    public function test_livewire_actions_cannot_touch_another_market(): void
    {
        $snapshot = $this->customersPageSnapshot();
        $archive = fn (Customer $customer) => [['path' => '', 'method' => 'archive', 'params' => [$customer->id]]];

        $this->livewireUpdate($snapshot, calls: $archive($this->customerB))->assertNotFound();
        $this->assertSame('active', $this->statusOf($this->customerB));

        $this->livewireUpdate($snapshot, calls: $archive($this->customerA))->assertOk();
        $this->assertSame('archived', $this->statusOf($this->customerA));
    }

    public function test_livewire_updates_stop_when_the_market_is_suspended(): void
    {
        $snapshot = $this->customersPageSnapshot();
        $this->marketA->update(['status' => 'suspended']);

        $this->livewireUpdate($snapshot, updates: ['search' => 'CUSTOMER'])->assertDontSee('CUSTOMER-AAA');
        $this->assertGuest();
    }

    public function test_api_owner_can_only_use_their_own_market(): void
    {
        $this->withToken($this->ownerA->createToken('t')->plainTextToken);

        $this->getJson('/api/v1/market-a/customers')->assertOk()->assertSee('CUSTOMER-AAA')->assertDontSee('CUSTOMER-BBB');
        $this->getJson('/api/v1/market-b/customers')->assertForbidden();
        $this->postJson('/api/v1/market-b/customers', ['name' => 'X'])->assertForbidden();
    }

    public function test_api_rejects_customers_of_another_market(): void
    {
        $this->withToken($this->ownerA->createToken('t')->plainTextToken);

        $this->postJson('/api/v1/market-a/payments', ['customer_id' => $this->customerB->id, 'amount' => 100, 'method' => 'cash'])
            ->assertJsonValidationErrors('customer_id');

        app(DebtLedgerService::class)->addPurchase([
            'tenant_id' => $this->customerA->tenant_id, 'customer_id' => $this->customerA->id, 'description' => 'x',
            'quantity' => 1, 'unit_price' => 100, 'transaction_date' => today(),
        ]);
        $this->postJson('/api/v1/market-a/payments', ['customer_id' => $this->customerA->id, 'amount' => 100, 'method' => 'cash'])
            ->assertCreated();
    }

    public function test_api_customer_cannot_record_their_own_payment(): void
    {
        $this->withToken($this->customerUserA->createToken('t')->plainTextToken)
            ->postJson('/api/v1/market-a/payments', ['customer_id' => $this->customerA->id, 'amount' => 100, 'method' => 'cash'])
            ->assertForbidden();

        $this->assertSame(0, Payment::withoutGlobalScopes()->count());
    }

    public function test_api_is_closed_for_a_suspended_market(): void
    {
        $this->marketA->update(['status' => 'suspended']);

        $this->withToken($this->ownerA->createToken('t')->plainTextToken)
            ->getJson('/api/v1/market-a/customers')
            ->assertForbidden();
    }

    public function test_sharing_a_phone_number_does_not_open_another_account(): void
    {
        $this->portalLogin('password-a')->assertRedirect(route('portal.dashboard', ['tenant' => 'market-a']));

        $this->marketsPage()->assertNoRedirect()->assertSee('ربط سوق آخر')
            ->assertViewHas('availableIds', [$this->customerUserA->id]);

        try {
            app(Markets::class)->enter($this->customerUserB->id, app(CustomerAuthService::class));
            $this->fail('Entered an account whose password was never verified.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        $this->assertAuthenticatedAs($this->customerUserA);
    }

    public function test_customer_with_the_same_password_can_still_switch_markets(): void
    {
        $this->customerUserB->update(['password' => 'password-a']);

        $this->portalLogin('password-a')->assertRedirect(route('portal.markets'));

        $this->marketsPage()->call('enter', $this->customerUserA->id);
        $this->assertAuthenticatedAs($this->customerUserA);

        $this->marketsPage()->call('enter', $this->customerUserB->id);
        $this->assertAuthenticatedAs($this->customerUserB);
    }

    public function test_customer_links_another_market_with_its_password(): void
    {
        $this->portalLogin('password-a');

        $this->marketsPage()->set('link_password', 'wrong')->call('link')->assertHasErrors('link_password');
        $this->assertTrue(Hash::check('password-b', $this->customerUserB->fresh()->password));

        $this->marketsPage()->set('link_password', 'password-b')->call('link')->assertHasNoErrors()
            ->assertSet('link_password', '')->assertSee(['تم ربط B', 'بكلمة مرورك الحالية فقط'])
            ->assertViewHas('availableIds', [$this->customerUserA->id, $this->customerUserB->id])
            ->call('enter', $this->customerUserB->id)
            ->assertRedirect(route('portal.dashboard', ['tenant' => 'market-b']));
        $this->assertAuthenticatedAs($this->customerUserB);

        // One password from now on, also after it is changed in one of the markets.
        app(TenantManager::class)->set($this->marketB);
        Livewire::test(ChangePassword::class, ['tenant' => $this->marketB])
            ->set('password', 'new-password')->set('password_confirmation', 'new-password')
            ->call('save')->assertHasNoErrors();
        app()->forgetInstance(TenantManager::class);

        foreach ([$this->customerUserA, $this->customerUserB] as $account) {
            $this->assertTrue(Hash::check('new-password', $account->fresh()->password));
        }
        auth()->logout();
        session()->flush();
        $this->portalLogin('new-password')->assertRedirect(route('portal.markets'));
    }

    public function test_changing_a_password_leaves_unlinked_accounts_alone(): void
    {
        $this->portalLogin('password-a');
        app(TenantManager::class)->set($this->marketA);

        Livewire::test(ChangePassword::class, ['tenant' => $this->marketA])
            ->set('password', 'new-password')->set('password_confirmation', 'new-password')
            ->call('save')->assertHasNoErrors();

        $this->assertTrue(Hash::check('password-b', $this->customerUserB->fresh()->password));
    }

    public function test_a_temporary_password_never_spreads_to_another_market(): void
    {
        $this->customerUserA->update(['must_change_password' => true]);
        $this->portalLogin('password-a');

        $this->marketsPage()->assertSee('غيّر كلمة المرور المؤقتة')
            ->set('link_password', 'password-b')->call('link')->assertHasErrors('link_password');
        $this->assertTrue(Hash::check('password-b', $this->customerUserB->fresh()->password));
    }

    public function test_new_customers_get_a_temporary_password_that_cannot_be_guessed(): void
    {
        $this->actingAs($this->ownerA);
        app(TenantManager::class)->set($this->marketA);
        $passwords = [];

        foreach (range(1, 20) as $ignored) {
            $passwords[] = $password = Livewire::test(Form::class, ['tenant' => $this->marketA, 'customer' => null])->get('temporary_password');
            $this->assertMatchesRegularExpression('/^[a-km-np-z2-9]{8}$/', $password);
        }
        $this->assertCount(20, array_unique($passwords));

        Livewire::test(Form::class, ['tenant' => $this->marketA, 'customer' => null])
            ->set('name', 'New')->set('phone', '07911111111')->set('temporary_password', $passwords[0])
            ->call('save')->assertHasNoErrors();
        $user = User::query()->where('phone', '07911111111')->sole();
        $this->assertTrue(Hash::check($passwords[0], $user->password) && $user->must_change_password);
    }

    public function test_market_owner_gives_a_customer_a_new_temporary_password(): void
    {
        // The customer uses one password in both markets, so a reset in one must not touch the other.
        $this->customerUserB->update(['password' => 'password-a']);
        $this->actingAs($this->ownerA);
        app(TenantManager::class)->set($this->marketA);

        $page = Livewire::test(Show::class, ['tenant' => $this->marketA, 'customer' => $this->customerA])
            ->assertSee('كلمة مرور جديدة')->call('resetPassword')->assertHasNoErrors();
        $password = $page->get('newPassword');
        $page->assertSee($password);

        $user = $this->customerUserA->fresh();
        $this->assertTrue(Hash::check($password, $user->password) && $user->must_change_password);
        $this->assertTrue(Hash::check('password-a', $this->customerUserB->fresh()->password));
        $this->assertDatabaseHas('activity_logs', ['action' => 'customer.password.reset', 'subject_id' => $user->id, 'user_id' => $this->ownerA->id]);

        auth()->logout();
        session()->flush();
        app()->forgetInstance(TenantManager::class);
        $this->portalLogin($password)->assertRedirect(route('portal.dashboard', ['tenant' => 'market-a']));
        $this->get('/portal/market-a/dashboard')->assertRedirect(route('portal.password', ['tenant' => 'market-a']));
    }

    public function test_an_inactive_market_owner_is_told_so_after_the_right_password(): void
    {
        app(SettingService::class)->set('landing_subscription_phone', '07712345678');
        $this->ownerA->update(['is_active' => false]);

        foreach ([[MarketLogin::class, []], [Login::class, ['tenant' => $this->marketA]]] as [$page, $parameters]) {
            Livewire::test($page, $parameters)->set('phone', '07700000001')->set('password', 'owner-pass')->call('login')
                ->assertHasErrors('phone')->assertSee(['الحساب غير نشط', '07712345678']);
            Livewire::test($page, $parameters)->set('phone', '07700000001')->set('password', 'wrong')->call('login')
                ->assertHasErrors('phone')->assertDontSee('غير نشط')->assertSee('كلمة المرور غير صحيحة');
        }
        $this->assertGuest();

        $this->ownerA->update(['is_active' => true]);
        Livewire::test(MarketLogin::class)->set('phone', '07700000001')->set('password', 'owner-pass')->call('login')
            ->assertRedirect(route('tenant.dashboard', ['tenant' => 'market-a']));
    }

    public function test_a_market_cannot_reset_a_password_in_another_market(): void
    {
        $this->actingAs($this->ownerA);

        Livewire::test(Show::class, ['tenant' => $this->marketB, 'customer' => $this->customerB])->assertForbidden();
        $this->assertTrue(Hash::check('password-b', $this->customerUserB->fresh()->password));
    }

    public function test_markets_page_shows_the_customers_current_name(): void
    {
        $this->customerA->update(['name' => 'RENAMED']);
        $this->portalLogin('password-a');

        $this->marketsPage()->assertSee('RENAMED')->assertDontSee('CUSTOMER-AAA');
    }

    public function test_linking_stops_after_repeated_wrong_passwords(): void
    {
        $this->portalLogin('password-a');
        $page = $this->marketsPage();

        foreach (range(1, 5) as $ignored) {
            $page->set('link_password', 'wrong')->call('link');
        }

        $page->set('link_password', 'password-b')->call('link')->assertHasErrors('link_password')->assertSee('محاولات كثيرة');
        $this->assertTrue(Hash::check('password-b', $this->customerUserB->fresh()->password));
    }

    public function test_a_closed_market_is_shown_but_cannot_be_opened(): void
    {
        $this->customerUserB->update(['password' => 'password-a']);
        $this->marketB->update(['status' => 'suspended']);

        $this->portalLogin('password-a')->assertRedirect(route('portal.dashboard', ['tenant' => 'market-a']));
        $this->marketsPage()->assertSee('غير متاح حالياً')->assertViewHas('availableIds', [$this->customerUserA->id])
            ->call('enter', $this->customerUserB->id)->assertForbidden();
        $this->assertAuthenticatedAs($this->customerUserA);

        $this->marketA->update(['status' => 'suspended']);
        auth()->logout();
        session()->flush();
        $this->portalLogin('password-a')->assertHasErrors('phone')->assertSee('السوق غير متاح حالياً');
        $this->assertGuest();
    }

    /** Opens the page without a tenant, as a new PHP process would. */
    private function marketsPage()
    {
        app()->forgetInstance(TenantManager::class);

        return Livewire::test(Markets::class);
    }

    private function makeCustomer(Tenant $tenant, string $name): Customer
    {
        return Customer::create(['tenant_id' => $tenant->id, 'name' => $name, 'phone' => self::SHARED_PHONE, 'status' => 'active']);
    }

    private function portalLogin(string $password)
    {
        return Livewire::test(GlobalLogin::class)
            ->set('phone', self::SHARED_PHONE)
            ->set('password', $password)
            ->call('login');
    }

    private function statusOf(Customer $customer): string
    {
        return Customer::withoutGlobalScopes()->findOrFail($customer->id)->status->value;
    }

    private function customersPageSnapshot(): string
    {
        $html = $this->actingAs($this->ownerA)->get('/app/market-a/customers')->assertOk()->getContent();
        preg_match_all('/wire:snapshot="([^"]+)"/', $html, $matches);

        return collect($matches[1])
            ->map(fn (string $snapshot) => html_entity_decode($snapshot, ENT_QUOTES))
            ->firstOrFail(fn (string $snapshot) => str_contains($snapshot, '"search"'));
    }

    /** Sends a real update request, starting without a tenant as a new PHP process would. */
    private function livewireUpdate(string $snapshot, array $updates = [], array $calls = []): TestResponse
    {
        app()->forgetInstance(TenantManager::class);

        return $this->withHeaders(['X-Livewire' => 'true'])->postJson(app('livewire')->getUpdateUri(), [
            'components' => [['snapshot' => $snapshot, 'updates' => (object) $updates, 'calls' => $calls]],
        ]);
    }
}
