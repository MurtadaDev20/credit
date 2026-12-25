<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\DebtTransaction;
use App\Models\Payment;
use App\Models\Tenant;
use App\Models\User;
use App\Services\DebtLedgerService;
use App\Services\InstallmentPaymentService;
use App\Services\UserAccountService;
use Tests\TestCase;

class BalanceAndApiTest extends TestCase
{
    private Tenant $market;

    private User $owner;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        // TestCase guarantees an in-memory database: every test starts empty and nothing is ever dropped.
        $this->artisan('migrate');
        $this->withoutVite();

        $this->market = Tenant::create(['name' => 'A', 'slug' => 'market-a', 'status' => 'active']);
        $this->owner = app(UserAccountService::class)
            ->createMarketOwner($this->market, ['name' => 'Owner', 'phone' => '07700000001'], 'owner-pass', false);
        $this->customer = Customer::create(['tenant_id' => $this->market->id, 'name' => 'Customer', 'phone' => '07900000000', 'status' => 'active']);
        $this->actingAs($this->owner);
    }

    public function test_editing_a_purchase_updates_the_balance_and_statement(): void
    {
        $purchase = $this->purchase(5000);
        $this->purchase(1000);
        $this->pay(2000);

        app(DebtLedgerService::class)->updatePurchase($purchase, ['description' => 'x', 'quantity' => 2, 'unit_price' => 4000]);

        $this->assertBalance(7000);
        $this->assertSame([8000, 9000, 7000], $this->customer->ledgerEntries()->orderBy('id')->pluck('balance_after')->map(fn ($b) => (int) $b)->all());
    }

    public function test_reports_can_be_exported(): void
    {
        $this->purchase(5000);

        foreach (['debts', 'collections', 'purchases'] as $type) {
            $response = $this->get("/app/market-a/reports/{$type}/excel")->assertOk()->assertDownload();
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        }
        $this->get('/app/market-a/reports/debts/pdf')->assertOk();
    }

    public function test_api_single_record_endpoints_work(): void
    {
        $this->purchase(100000);
        $payment = $this->pay(40000);
        $this->withToken($this->owner->createToken('t')->plainTextToken);
        $api = '/api/v1/market-a';

        $this->getJson("{$api}/customers/{$this->customer->id}")->assertOk()->assertJsonPath('data.balance', 60000);
        $this->putJson("{$api}/customers/{$this->customer->id}", ['name' => 'New name', 'phone' => '07900000000'])
            ->assertOk()->assertJsonPath('data.name', 'New name');
        $this->getJson("{$api}/invoices")->assertNotFound();
        $this->getJson("{$api}/payments/{$payment->id}")->assertOk()->assertJsonPath('data.id', $payment->id);

        $this->deleteJson("{$api}/payments/{$payment->id}")->assertOk();
        $this->deleteJson("{$api}/payments/{$payment->id}")->assertUnprocessable();
        $this->assertBalance(100000);
    }

    public function test_api_does_not_expose_records_of_another_market(): void
    {
        $other = Tenant::create(['name' => 'B', 'slug' => 'market-b', 'status' => 'active']);
        $foreign = Customer::withoutGlobalScopes()->create(['tenant_id' => $other->id, 'name' => 'Foreign', 'status' => 'active']);
        $this->withToken($this->owner->createToken('t')->plainTextToken);

        $this->getJson("/api/v1/market-a/customers/{$foreign->id}")->assertNotFound();
        $this->putJson("/api/v1/market-a/customers/{$foreign->id}", ['name' => 'X'])->assertNotFound();
        $this->deleteJson("/api/v1/market-a/customers/{$foreign->id}")->assertNotFound();
        $this->getJson("/api/v1/market-b/customers/{$foreign->id}")->assertForbidden();
    }

    public function test_api_only_deletes_customers_without_financial_history(): void
    {
        $empty = Customer::create(['tenant_id' => $this->market->id, 'name' => 'Empty', 'status' => 'active']);
        $this->purchase(5000);
        $this->withToken($this->owner->createToken('t')->plainTextToken);

        $this->deleteJson("/api/v1/market-a/customers/{$this->customer->id}")->assertUnprocessable();
        $this->assertNotSoftDeleted($this->customer);
        $this->deleteJson("/api/v1/market-a/customers/{$empty->id}")->assertOk();
        $this->assertSoftDeleted($empty);
    }

    public function test_api_rejects_invalid_values_instead_of_crashing(): void
    {
        $this->withToken($this->owner->createToken('t')->plainTextToken);
        $api = '/api/v1/market-a';

        $this->postJson("{$api}/customers", ['name' => 'Dup', 'phone' => '07900000000'])->assertJsonValidationErrors('phone');
        $this->putJson("{$api}/customers/{$this->customer->id}", ['status' => 'nope'])->assertJsonValidationErrors('status');
        $this->postJson("{$api}/payments", ['customer_id' => $this->customer->id, 'amount' => 1, 'method' => 'nope'])
            ->assertJsonValidationErrors('method');
    }

    private function purchase(int $amount): DebtTransaction
    {
        return app(DebtLedgerService::class)->addPurchase([
            'tenant_id' => $this->market->id,
            'customer_id' => $this->customer->id,
            'description' => 'item',
            'quantity' => 1,
            'unit_price' => $amount,
            'transaction_date' => today(),
        ]);
    }

    private function pay(int $amount): Payment
    {
        return app(InstallmentPaymentService::class)->payLegacy($this->customer, $amount);
    }

    /** The stored balance and the last statement line must always agree. */
    private function assertBalance(int $expected): void
    {
        $customer = Customer::withoutGlobalScopes()->findOrFail($this->customer->id);

        $this->assertSame($expected, $customer->balance);
        $this->assertSame($expected, (int) $customer->ledgerEntries()->latest('id')->first()->balance_after);
    }
}
