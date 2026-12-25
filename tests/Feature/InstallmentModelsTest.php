<?php

namespace Tests\Feature;

use App\Enums\ContractStatus;
use App\Enums\InstallmentStatus;
use App\Enums\PaymentKind;
use App\Models\Customer;
use App\Models\Installment;
use App\Models\InstallmentContract;
use App\Models\Payment;
use App\Models\Tenant;
use App\Support\TenantManager;
use Illuminate\Database\QueryException;
use Tests\TestCase;

class InstallmentModelsTest extends TestCase
{
    private Tenant $market;

    protected function setUp(): void
    {
        parent::setUp();

        // TestCase guarantees an in-memory database: every test starts empty and nothing is ever dropped.
        $this->artisan('migrate');
        $this->travelTo('2027-03-15 13:00:00');
        $this->market = $this->makeMarket('market-a');
    }

    public function test_status_is_derived_from_dates_and_amounts(): void
    {
        $contract = $this->makeContract($this->market);

        $cases = [
            ['2027-03-14', 0, InstallmentStatus::Overdue],
            ['2027-03-14', 400, InstallmentStatus::Overdue],
            ['2027-03-14', 1000, InstallmentStatus::Paid],
            ['2027-03-15', 0, InstallmentStatus::DueToday],
            ['2027-03-16', 400, InstallmentStatus::Partial],
            ['2027-03-16', 0, InstallmentStatus::Upcoming],
        ];

        foreach ($cases as $i => [$date, $paid, $expected]) {
            $installment = $this->makeInstallment($contract, $i + 1, $date, $paid);
            $this->assertSame($expected, $installment->status(), "{$date} paid {$paid}");
        }
    }

    public function test_scopes(): void
    {
        $contract = $this->makeContract($this->market);
        $this->makeInstallment($contract, 1, '2027-03-13', 1000);
        $this->makeInstallment($contract, 2, '2027-03-14', 400);
        $this->makeInstallment($contract, 3, '2027-03-15');
        $this->makeInstallment($contract, 4, '2027-03-16');

        $numbers = fn ($query) => $query->orderBy('number')->pluck('number')->all();

        $this->assertSame([2, 3, 4], $numbers(Installment::unpaid()));
        $this->assertSame([2], $numbers(Installment::overdue()));
        $this->assertSame([2, 3], $numbers(Installment::dueBetween(today()->subDay(), today())));

        $contract->update(['status' => ContractStatus::Cancelled]);
        $this->assertSame([], $numbers(Installment::unpaid()));
        $this->assertSame([], $numbers(Installment::overdue()));
    }

    public function test_contracts_and_installments_are_scoped_to_the_market(): void
    {
        $other = $this->makeMarket('market-b');
        $mine = $this->makeContract($this->market);
        $theirs = $this->makeContract($other);
        $this->makeInstallment($mine, 1, '2027-04-01');
        $this->makeInstallment($theirs, 1, '2027-04-01');

        app(TenantManager::class)->set($this->market);

        $this->assertSame([$mine->id], InstallmentContract::pluck('id')->all());
        $this->assertSame([$mine->id], Installment::pluck('installment_contract_id')->all());
        $this->assertNull(InstallmentContract::find($theirs->id));
    }

    public function test_contract_numbers_are_unique_within_a_market_only(): void
    {
        $this->makeContract($this->market);
        $this->makeContract($this->makeMarket('market-b'));

        $this->expectException(QueryException::class);
        $this->makeContract($this->market);
    }

    public function test_a_customer_with_a_contract_cannot_be_deleted_from_the_database(): void
    {
        $contract = $this->makeContract($this->market);

        $this->expectException(QueryException::class);
        $contract->customer->forceDelete();
    }

    public function test_existing_style_payments_default_to_legacy(): void
    {
        $contract = $this->makeContract($this->market);
        $payment = Payment::create([
            'tenant_id' => $this->market->id,
            'customer_id' => $contract->customer_id,
            'payment_number' => 'PAY-000001',
            'amount' => 1000,
            'paid_at' => now(),
        ])->fresh();

        $this->assertSame(PaymentKind::Legacy, $payment->kind);
        $this->assertNull($payment->installment_contract_id);
    }

    private function makeMarket(string $slug): Tenant
    {
        return Tenant::create(['name' => $slug, 'slug' => $slug, 'status' => 'active']);
    }

    private function makeContract(Tenant $market): InstallmentContract
    {
        $customer = Customer::create(['tenant_id' => $market->id, 'name' => 'Customer', 'status' => 'active']);

        return InstallmentContract::create([
            'tenant_id' => $market->id,
            'customer_id' => $customer->id,
            'contract_number' => 'CON-000001',
            'contract_date' => '2027-01-01',
            'cash_price' => 6000,
            'total_price' => 6000,
            'financed_amount' => 6000,
            'installments_count' => 6,
            'first_due_date' => '2027-03-13',
            'status' => ContractStatus::Active,
        ]);
    }

    private function makeInstallment(InstallmentContract $contract, int $number, string $dueDate, int $paid = 0): Installment
    {
        return Installment::create([
            'tenant_id' => $contract->tenant_id,
            'installment_contract_id' => $contract->id,
            'customer_id' => $contract->customer_id,
            'number' => $number,
            'due_date' => $dueDate,
            'amount' => 1000,
            'paid_amount' => $paid,
        ]);
    }
}
