<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Tenant;
use App\Models\User;
use App\Services\UserAccountService;
use App\Support\MarketTour;
use Tests\TestCase;

class MarketTourTest extends TestCase
{
    private Tenant $market;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        // TestCase guarantees an in-memory database: every test starts empty and nothing is ever dropped.
        $this->artisan('migrate');
        $this->withoutVite();

        $this->market = Tenant::create(['name' => 'A', 'slug' => 'market-a', 'status' => 'active']);
        $this->owner = app(UserAccountService::class)->createMarketOwner($this->market, ['name' => 'O', 'phone' => '07700000001'], 'owner-pass', false);
    }

    public function test_every_step_opens_and_its_place_is_on_the_page(): void
    {
        foreach (['owner' => $this->owner, 'employee' => $this->employee()] as $who => $user) {
            $this->actingAs($user);
            $steps = MarketTour::steps($user, $this->market);
            $this->assertCount($who === 'owner' ? 12 : 9, $steps);

            foreach ($steps as $step) {
                $this->get($step['url'])->assertOk()->assertSee('data-tour="'.$step['target'].'"', false)
                    ->assertSee('data-market-tour', false)->assertSee('data-tour-start', false);
            }
        }
    }

    public function test_it_waits_for_the_password_change_and_is_not_shown_to_customers(): void
    {
        $this->owner->update(['must_change_password' => true]);
        $this->actingAs($this->owner->refresh())->get('/app/market-a/password/change')->assertOk()->assertDontSee('data-market-tour', false);

        $profile = Customer::create(['tenant_id' => $this->market->id, 'name' => 'C', 'phone' => '07700000009', 'status' => 'active']);
        $customer = app(UserAccountService::class)->createCustomerUser($profile, 'customer-pass', false);
        $this->actingAs($customer)->get('/portal/market-a/dashboard')->assertOk()->assertDontSee('data-market-tour', false);
    }

    private function employee(): User
    {
        app(UserAccountService::class)->createEmployee($this->market, 'E', '07700000002');
        $employee = User::query()->where('phone', '07700000002')->sole();
        $employee->update(['must_change_password' => false]);

        return $employee;
    }
}
