<?php

namespace Tests\Feature;

use App\Livewire\Portal\Auth\GlobalLogin;
use App\Livewire\Portal\Markets;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Tenant;
use App\Models\User;
use App\Services\CustomerAuthService;
use App\Services\DebtLedgerService;
use App\Services\UserAccountService;
use App\Support\TenantManager;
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

        // Only one market is offered, so the picker goes straight back to it.
        $this->marketsPage()->assertRedirect(route('portal.dashboard', ['tenant' => 'market-a']));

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
