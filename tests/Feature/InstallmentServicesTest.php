<?php

namespace Tests\Feature;

use App\Enums\ContractStatus;
use App\Enums\LedgerEntryType;
use App\Enums\PaymentKind;
use App\Enums\PaymentStatus;
use App\Livewire\Tenant\Customers\Show;
use App\Livewire\Tenant\Payments\Create;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\InstallmentContract;
use App\Models\Payment;
use App\Models\Tenant;
use App\Models\User;
use App\Services\DebtLedgerService;
use App\Services\InstallmentContractService;
use App\Services\InstallmentPaymentService;
use App\Services\UserAccountService;
use Closure;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class InstallmentServicesTest extends TestCase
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
        $this->travelTo('2027-01-01 10:00:00');

        $this->market = Tenant::create(['name' => 'A', 'slug' => 'market-a', 'status' => 'active']);
        $this->owner = app(UserAccountService::class)
            ->createMarketOwner($this->market, ['name' => 'Owner', 'phone' => '07700000001'], 'owner-pass', false);
        $this->customer = $this->makeCustomer($this->market);
        $this->actingAs($this->owner);
    }

    public function test_reference_example_from_contract_to_partial_payment(): void
    {
        $contract = $this->contract();

        $this->assertSame([1000000, 200000, 1200000, 1000000], [
            $contract->cash_price, $contract->markup_amount, $contract->total_price, $contract->financed_amount,
        ]);
        $this->assertSame([...array_fill(0, 11, 83250), 84250], $contract->installments->pluck('amount')->all());
        $this->assertSame('CON-000001', $contract->contract_number);
        $this->assertStatement([1200000, 1000000]);

        $down = $contract->payments()->sole();
        $this->assertSame(PaymentKind::DownPayment, $down->kind);
        $this->assertSame(200000, (int) $down->amount);

        $payment = $this->pay($contract, 100000);

        $this->assertSame([83250, 16750, 0], $this->paid($contract, 3));
        $this->assertSame([83250, 16750], $payment->allocations()->orderBy('id')->pluck('amount')->all());
        $this->assertNotNull($contract->installments()->first()->paid_at);
        $this->assertStatement([1200000, 1000000, 900000]);
    }

    public function test_totals_sent_by_the_client_are_ignored(): void
    {
        $contract = $this->contract([
            'total_price' => 1, 'financed_amount' => 1, 'cash_price' => 1,
            'items' => [['description' => 'TV', 'quantity' => 2, 'unit_price' => 500000, 'total' => 5]],
        ]);

        $this->assertSame(1200000, $contract->total_price);
        $this->assertSame(1000000, $contract->items()->sole()->total);
    }

    public function test_invalid_contracts_save_nothing(): void
    {
        $this->assertRejected('down_payment', fn () => $this->contract(['down_payment' => 1200000]));
        $this->assertRejected('installments_count', fn () => $this->contract(['installments_count' => 61]));
        $this->assertRejected('first_due_date', fn () => $this->contract(['first_due_date' => '2026-12-31']));
        $this->assertRejected('items', fn () => $this->contract(['items' => []]));
        $this->assertRejected('items', fn () => $this->contract(['items' => [['description' => 'x', 'quantity' => 1, 'unit_price' => -5]]]));

        $this->assertSame(0, InstallmentContract::count());
        $this->assertSame(0, Payment::count());
        $this->assertSame(0, $this->customer->ledgerEntries()->count());
    }

    public function test_paying_everything_completes_the_contract_and_excess_is_rejected(): void
    {
        $contract = $this->contract();

        $this->assertRejected('amount', fn () => $this->pay($contract, 1000001));
        $this->assertRejected('amount', fn () => $this->pay($contract, 0));
        $this->assertRejected('amount', fn () => $this->pay($contract, -5));

        $this->pay($contract, 100000);
        $this->pay($contract, 900000);

        $this->assertSame(ContractStatus::Completed, $contract->fresh()->status);
        $this->assertNotNull($contract->fresh()->completed_at);
        $this->assertStatement([1200000, 1000000, 900000, 0]);
        $this->assertRejected('amount', fn () => $this->pay($contract, 1));
    }

    public function test_cancelling_a_payment_restores_installments_once(): void
    {
        $contract = $this->contract();
        $this->pay($contract, 100000);
        $last = $this->pay($contract, 900000);

        $this->cancelPayment($last);

        $this->assertSame(ContractStatus::Active, $contract->fresh()->status);
        $this->assertNull($contract->fresh()->completed_at);
        $this->assertSame([83250, 16750, 0], $this->paid($contract, 3));
        $this->assertNull($contract->installments()->where('number', 2)->sole()->paid_at);
        $this->assertStatement([1200000, 1000000, 900000, 0, 900000]);

        $this->assertRejected('payment', fn () => $this->cancelPayment($last));
        $this->assertBalance(900000);
    }

    public function test_cancelling_an_earlier_payment_leaves_the_later_one_in_place(): void
    {
        $contract = $this->contract();
        $first = $this->pay($contract, 83250);
        $this->pay($contract, 83250);

        $this->cancelPayment($first);
        $this->assertSame([0, 83250, 0], $this->paid($contract, 3));

        // The gap left by the cancelled payment is the oldest unpaid installment again.
        $this->pay($contract, 100000);
        $this->assertSame([83250, 83250, 16750], $this->paid($contract, 3));
        $this->assertBalance(1000000 - 83250 - 100000);
    }

    public function test_down_payment_cannot_be_cancelled_alone(): void
    {
        $contract = $this->contract();

        $this->assertRejected('payment', fn () => $this->cancelPayment($contract->payments()->sole()));
        $this->assertBalance(1000000);
    }

    public function test_cancelling_a_contract_keeping_its_payments(): void
    {
        $contract = $this->contract();
        $payment = $this->pay($contract, 100000);

        app(InstallmentContractService::class)->cancel($contract, 'returned');

        $this->assertSame(ContractStatus::Cancelled, $contract->fresh()->status);
        $this->assertSame('returned', $contract->fresh()->cancel_reason);
        $this->assertSame(PaymentStatus::Completed, $payment->fresh()->status);
        $this->assertStatement([1200000, 1000000, 900000, 0]);

        $this->assertRejected('contract', fn () => app(InstallmentContractService::class)->cancel($contract, 'again'));
        $this->assertRejected('payment', fn () => $this->cancelPayment($payment));
        $this->assertRejected('amount', fn () => $this->pay($contract, 1000));
    }

    public function test_cancelling_a_contract_with_its_payments(): void
    {
        $contract = $this->contract();
        $this->pay($contract, 100000);
        $this->cancelPayment($this->pay($contract, 5000));

        app(InstallmentContractService::class)->cancel($contract, 'mistake', reversePayments: true);

        $this->assertSame(0, $contract->payments()->where('status', PaymentStatus::Completed)->count());
        $this->assertSame(0, (int) $contract->installments()->sum('paid_amount'));
        // The payment cancelled earlier must not be reversed a second time.
        $this->assertStatement([1200000, 1000000, 900000, 895000, 900000, 1100000, 1200000, 0]);
    }

    public function test_cancelling_a_completed_contract(): void
    {
        $contract = $this->contract();
        $this->pay($contract, 1000000);

        $this->assertRejected('contract', fn () => app(InstallmentContractService::class)->cancel($contract, 'x'));
        $this->assertRejected('reason', fn () => app(InstallmentContractService::class)->cancel($contract, ' ', true));

        app(InstallmentContractService::class)->cancel($contract, 'mistake', true);
        $this->assertSame(ContractStatus::Cancelled, $contract->fresh()->status);
        $this->assertBalance(0);
    }

    public function test_legacy_debt_and_contracts_do_not_touch_each_other(): void
    {
        $this->purchase(50000);
        $contract = $this->contract();
        $this->assertStatement([50000, 1250000, 1050000]);

        $this->assertRejected('amount', fn () => $this->payLegacy(50001));
        $legacy = $this->payLegacy(20000);
        $this->assertSame([PaymentKind::Legacy, null], [$legacy->kind, $legacy->installment_contract_id]);
        $this->assertSame([30000, 1000000], $this->parts());

        $this->pay($contract, 1000000);
        $this->assertSame([30000, 0], $this->parts());

        $this->cancelPayment($legacy);
        $this->assertSame([50000, 0], $this->parts());
        $this->assertBalance(50000);

        app(InstallmentContractService::class)->cancel($contract, 'mistake', true);
        $this->assertSame([50000, 0], $this->parts());
        $this->assertBalance(50000);

        $this->payLegacy(50000);
        $this->assertRejected('amount', fn () => $this->payLegacy(1));
    }

    public function test_numbers_continue_from_the_highest_and_are_separate_per_market(): void
    {
        $this->purchase(5000);
        $this->payLegacy(1000)->update(['payment_number' => 'PAY-000007']);
        $this->assertSame('PAY-000008', $this->payLegacy(1000)->payment_number);

        Payment::query()->where('payment_number', 'PAY-000008')->update(['payment_number' => 'PAY-1000000']);
        $this->assertSame('PAY-1000001', $this->payLegacy(1000)->payment_number);

        $this->contract();
        $this->assertSame('CON-000002', $this->contract()->contract_number);
        $other = Tenant::create(['name' => 'B', 'slug' => 'market-b', 'status' => 'active']);
        $this->assertSame('CON-000001', $this->contract(customer: $this->makeCustomer($other))->contract_number);
    }

    public function test_a_customer_of_another_market_is_refused(): void
    {
        $foreign = $this->makeCustomer(Tenant::create(['name' => 'B', 'slug' => 'market-b', 'status' => 'active']));

        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $this->contract(['customer_id' => $foreign->id]);
    }

    public function test_only_notes_and_guarantor_can_be_edited(): void
    {
        $contract = $this->contract();

        app(InstallmentContractService::class)->updateDetails($contract, [
            'guarantor_name' => 'Guarantor', 'total_price' => 1, 'status' => 'cancelled', 'customer_id' => 99,
        ]);

        $contract->refresh();
        $this->assertSame(['Guarantor', 1200000, $this->customer->id], [$contract->guarantor_name, $contract->total_price, $contract->customer_id]);
        $this->assertTrue($contract->isActive());
    }

    public function test_operations_are_logged(): void
    {
        $contract = $this->contract();
        $this->cancelPayment($this->pay($contract, 1000));
        app(InstallmentContractService::class)->cancel($contract, 'x');

        $this->assertSame(
            ['contract.created', 'payment.created', 'payment.cancelled', 'contract.cancelled'],
            ActivityLog::query()->orderBy('id')->pluck('action')->filter(fn ($a) => str_starts_with($a, 'contract.') || str_starts_with($a, 'payment.'))->values()->all(),
        );
    }

    public function test_payment_screen_pays_a_contract_or_the_legacy_debt(): void
    {
        $this->purchase(50000);
        $contract = $this->contract();
        $foreign = $this->contract(customer: $this->makeCustomer($this->market));

        $this->get('/app/market-a/payments/create?customer='.$this->customer->id)->assertOk()->assertSee($contract->contract_number);

        $screen = fn () => Livewire::test(Create::class, ['tenant' => $this->market])->set('customer_id', (string) $this->customer->id);

        $screen()->set('target', (string) $contract->id)->set('amount', '83250')->call('save')->assertHasNoErrors();
        $screen()->set('target', 'legacy')->set('amount', '10000')->call('save')->assertHasNoErrors();
        $this->assertSame([40000, 916750], $this->parts());

        $screen()->set('target', (string) $foreign->id)->set('amount', '1000')->call('save')->assertHasErrors('target');
        $screen()->set('target', 'legacy')->set('amount', '40001')->call('save')->assertHasErrors('amount');
        $screen()->set('amount', '1000')->call('save')->assertHasErrors('target');
        $this->assertSame([40000, 916750], $this->parts());
    }

    public function test_customer_page_payment_only_covers_the_legacy_debt(): void
    {
        $this->purchase(50000);
        $this->contract();
        $this->get('/app/market-a/customers/'.$this->customer->id)->assertOk();

        $page = Livewire::test(Show::class, ['tenant' => $this->market, 'customer' => $this->customer]);
        $page->set('payment_amount', '50001')->call('addPayment')->assertHasErrors('payment_amount');
        $page->set('payment_amount', '50000')->call('addPayment')->assertHasNoErrors();

        $this->assertSame([0, 1000000], $this->parts());
    }

    public function test_api_payments_use_the_same_path(): void
    {
        $contract = $this->contract();
        $foreign = $this->contract(customer: $this->makeCustomer($this->market));
        $this->withToken($this->owner->createToken('t')->plainTextToken);
        $url = '/api/v1/market-a/payments';
        $body = ['customer_id' => $this->customer->id, 'contract_id' => $contract->id, 'amount' => 100000, 'method' => 'cash'];

        $id = $this->postJson($url, $body)->assertCreated()->assertJsonPath('data.contract_id', $contract->id)->json('data.id');
        $this->assertBalance(900000);
        $this->postJson($url, [...$body, 'contract_id' => $foreign->id])->assertJsonValidationErrors('contract_id');
        $this->postJson($url, [...$body, 'contract_id' => null])->assertJsonValidationErrors('amount');
        $this->deleteJson("{$url}/{$id}")->assertOk();
        $this->deleteJson($url.'/'.$contract->payments()->where('kind', PaymentKind::DownPayment)->sole()->id)->assertUnprocessable();
        $this->assertBalance(1000000);
    }

    public function test_balance_check_reports_differences_without_changing_them(): void
    {
        $this->contract();
        $this->artisan('balances:check')->expectsOutputToContain('0 differ')->assertSuccessful();

        Customer::query()->whereKey($this->customer->id)->update(['balance' => 5]);
        $this->artisan('balances:check')->expectsOutputToContain('1 differ')->assertSuccessful();
        $this->assertSame(5, $this->customer->fresh()->balance);
    }

    private function makeCustomer(Tenant $market): Customer
    {
        return Customer::create(['tenant_id' => $market->id, 'name' => 'Customer', 'status' => 'active']);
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
            'frequency' => 'monthly',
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

    private function pay(InstallmentContract $contract, int $amount): Payment
    {
        return app(InstallmentPaymentService::class)->pay($contract, $amount);
    }

    private function payLegacy(int $amount): Payment
    {
        return app(InstallmentPaymentService::class)->payLegacy($this->customer, $amount);
    }

    private function cancelPayment(Payment $payment): Payment
    {
        return app(InstallmentPaymentService::class)->cancel($payment);
    }

    private function paid(InstallmentContract $contract, int $count): array
    {
        return $contract->installments()->limit($count)->pluck('paid_amount')->all();
    }

    /** @return array{int, int} legacy balance, installments balance */
    private function parts(): array
    {
        return [$this->customer->legacyBalance(), $this->customer->installmentsBalance()];
    }

    private function assertRejected(string $field, Closure $operation): void
    {
        try {
            $operation();
            $this->fail("Expected a rejection on {$field}.");
        } catch (ValidationException $exception) {
            $this->assertSame([$field], array_keys($exception->errors()));
        }
    }

    /** The stored balance and the last statement line must always agree. */
    private function assertBalance(int $expected): void
    {
        $this->assertSame($expected, $this->customer->fresh()->balance);
        $this->assertSame($expected, (int) $this->customer->ledgerEntries()->latest('id')->first()->balance_after);
    }

    /** Every running balance is right, and each follows from the previous one. */
    private function assertStatement(array $balances): void
    {
        $entries = $this->customer->ledgerEntries()->orderBy('id')->get();
        $running = 0;

        $this->assertSame($balances, $entries->map(fn ($e) => (int) $e->balance_after)->all());
        $this->assertSame(LedgerEntryType::class, $entries[0]->type::class);

        foreach ($entries as $entry) {
            $running += (int) $entry->debit - (int) $entry->credit;
            $this->assertSame($running, (int) $entry->balance_after);
        }

        $this->assertBalance(end($balances));
    }
}
