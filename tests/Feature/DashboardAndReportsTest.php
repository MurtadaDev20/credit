<?php

namespace Tests\Feature;

use App\Exports\ReportExport;
use App\Livewire\Tenant\Dashboard;
use App\Livewire\Tenant\Reports\Index;
use App\Models\Customer;
use App\Models\Installment;
use App\Models\InstallmentContract;
use App\Models\Tenant;
use App\Models\User;
use App\Services\DashboardService;
use App\Services\DebtLedgerService;
use App\Services\InstallmentContractService;
use App\Services\InstallmentPaymentService;
use App\Services\ReportExportService;
use App\Services\UserAccountService;
use App\Support\ReportPeriod;
use App\Support\TenantManager;
use Livewire\Livewire;
use Maatwebsite\Excel\Excel;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class DashboardAndReportsTest extends TestCase
{
    private Tenant $market;

    private Customer $ali;

    private Customer $hasan;

    /** Today is 31-03-2027, so "the previous months" must not skip February. */
    protected function setUp(): void
    {
        parent::setUp();

        // TestCase guarantees an in-memory database: every test starts empty and nothing is ever dropped.
        $this->artisan('migrate');
        $this->withoutVite();
        $this->travelTo('2027-03-31 10:00:00');

        $this->market = Tenant::create(['name' => 'A', 'slug' => 'market-a', 'status' => 'active']);
        $this->actingAs($this->makeOwner($this->market, '07700000001'));
        app(TenantManager::class)->set($this->market);
        $this->ali = $this->makeCustomer($this->market, 'Ali', '07701234567');
        $this->hasan = $this->makeCustomer($this->market, '=1+1');
    }

    public function test_dashboard_figures(): void
    {
        $this->scenario();

        $stats = app(DashboardService::class)->stats();
        $this->assertSame([
            'total_remaining' => 3000 + 1500 + 700,
            'due_today' => 1000,
            'due_this_month' => 1000 + 500,
            'overdue_amount' => 500 + 500 + 500,
            'overdue_count' => 3,
            'collected_today' => 300,
            'collected_this_month' => 300 + 1000,
            'active_contracts' => 2,
            'total_customers' => 2,
        ], $stats);

        $overdue = app(DashboardService::class)->mostOverdueCustomers();
        $this->assertSame([[$this->hasan->id, 1500, 3, '2027-01-10']], $overdue
            ->map(fn ($row) => [$row->customer_id, $row->overdue_amount, $row->overdue_count, $row->oldest_due_date->toDateString()])->all());

        $this->assertSame([0, 0, 0, 0, 500, 1300], array_column(app(DashboardService::class)->monthlyCollections(), 'total'));
        Livewire::test(Dashboard::class, ['tenant' => $this->market])->assertOk()->assertSee(['أكثر العملاء تأخراً', '5,200 د.ع']);
        $this->get('/app/market-a/dashboard')->assertOk();
    }

    public function test_an_overpaid_account_does_not_reduce_the_total(): void
    {
        $this->contract($this->ali, 1000, 1, '2027-04-01');
        Customer::query()->whereKey($this->hasan->id)->update(['balance' => -800002]);

        $this->assertSame(1000, app(DashboardService::class)->stats()['total_remaining']);
    }

    public function test_due_report_covers_only_unpaid_installments_in_the_period(): void
    {
        $this->scenario();

        $this->assertSame([
            ['2027-03-10', '=1+1', '—', 'CON-000002', '4/4', 500, 500],
            ['2027-03-31', 'Ali', '07701234567', 'CON-000001', '1/3', 1000, 1000],
        ], $this->rows('due', '2027-03-01', '2027-03-31'));
        $this->assertSame(['المتبقي' => '1,500 د.ع'], $this->summary('due', '2027-03-01', '2027-03-31'));
        $this->assertSame([], $this->rows('due', '2026-01-01', '2026-12-31'));
    }

    public function test_arrears_buckets_have_exact_edges(): void
    {
        // Days late: 0, 1, 30, 31, 60, 61.
        foreach (['2027-03-31' => 1000, '2027-03-30' => 2000, '2027-03-01' => 3000, '2027-02-28' => 4000, '2027-01-30' => 5000, '2027-01-29' => 6000] as $date => $amount) {
            $this->contract($this->ali, $amount, 1, $date);
        }

        $rows = $this->rows('arrears');
        $this->assertSame([61, 60, 31, 30, 1], array_column($rows, 5));
        $this->assertSame(['أكثر من 60 يوم', '31-60 يوم', '31-60 يوم', '1-30 يوم', '1-30 يوم'], array_column($rows, 6));
        $this->assertSame([
            '1-30 يوم' => '5,000 د.ع', '31-60 يوم' => '9,000 د.ع', 'أكثر من 60 يوم' => '6,000 د.ع', 'المجموع' => '20,000 د.ع',
        ], $this->summary('arrears'));
    }

    public function test_collections_and_contracts_reports(): void
    {
        $this->scenario();

        $rows = $this->rows('collections', '2027-03-01', '2027-03-31');
        $this->assertSame([300, 1000], array_column($rows, 5));
        $this->assertSame(['رصيد سابق', 'CON-000003'], array_column($rows, 3));
        $this->assertSame(['المجموع' => '1,300 د.ع'], $this->summary('collections', '2027-03-01', '2027-03-31'));

        // The cancelled contract is listed but not counted.
        $this->assertCount(3, $this->rows('contracts', '2026-12-01', '2027-03-31'));
        $this->assertSame(
            ['العقود غير الملغاة' => '2', 'مجموع الأسعار' => '5,000 د.ع', 'المتبقي' => '4,500 د.ع'],
            $this->summary('contracts', '2026-12-01', '2027-03-31'),
        );
    }

    public function test_every_report_opens_and_exports(): void
    {
        $this->scenario();

        foreach (array_keys(ReportExportService::TYPES) as $type) {
            $page = Livewire::test(Index::class, ['tenant' => $this->market])->set('tab', $type)->assertOk();
            $this->assertCount(count($page->viewData('headings')), $page->viewData('rows')->first());

            $query = 'from=2027-01-01&to=2027-03-31';
            $this->get("/app/market-a/reports/{$type}/excel?{$query}")->assertOk()->assertDownload();
            $pdf = $this->get("/app/market-a/reports/{$type}/pdf?{$query}")->assertOk();
            $this->assertStringStartsWith('%PDF', $pdf->getContent());
        }

        $this->get('/app/market-a/reports?tab=bogus')->assertOk();
        foreach (['debts', 'purchases', 'bogus'] as $type) {
            $this->get("/app/market-a/reports/{$type}/excel")->assertNotFound();
        }
    }

    public function test_excel_keeps_phones_and_text_and_real_numbers(): void
    {
        $this->scenario();

        $file = $this->get('/app/market-a/reports/due/excel?from=2027-03-01&to=2027-03-31')->baseResponse->getFile()->getPathname();
        // Reading must not go through the export's own text rule.
        Cell::setValueBinder(new DefaultValueBinder);
        $sheet = IOFactory::createReader('Xlsx')->load($file)->getActiveSheet();

        $this->assertTrue($sheet->getRightToLeft());
        $this->assertSame('المتبقي (د.ع)', $sheet->getCell('G1')->getValue());
        $this->assertSame(['=1+1', DataType::TYPE_STRING], [$sheet->getCell('B2')->getValue(), $sheet->getCell('B2')->getDataType()]);
        $this->assertSame('07701234567', $sheet->getCell('C3')->getValue());
        $this->assertSame([1000, DataType::TYPE_NUMERIC], [$sheet->getCell('G3')->getValue(), $sheet->getCell('G3')->getDataType()]);
    }

    public function test_invalid_periods_are_refused(): void
    {
        foreach ([['2027-03-31', '2027-03-01'], ['bad', '2027-03-01'], ['', '']] as [$from, $to]) {
            Livewire::test(Index::class, ['tenant' => $this->market])->set('from', $from)->set('to', $to)
                ->assertOk()->assertViewHas('rows', null)->assertViewHas('periodError', fn ($error) => preg_match('/\p{Arabic}/u', $error) === 1);
            $this->getJson("/app/market-a/reports/due/pdf?from={$from}&to={$to}")->assertUnprocessable();
        }
    }

    public function test_a_pdf_too_large_to_build_is_refused(): void
    {
        $contract = $this->contract($this->ali, 1000, 1, '2027-03-31');
        $row = ['tenant_id' => $this->market->id, 'installment_contract_id' => $contract->id, 'customer_id' => $this->ali->id, 'due_date' => '2027-03-31', 'amount' => 1000];
        foreach (array_chunk(range(2, 1001), 100) as $numbers) {
            Installment::query()->insert(array_map(fn ($number) => [...$row, 'number' => $number], $numbers));
        }

        $this->get('/app/market-a/reports/due/pdf')->assertRedirect()->assertSessionHas('toast.type', 'error');
        $this->get('/app/market-a/reports/due/excel')->assertOk()->assertDownload();
    }

    public function test_excel_amounts_show_commas_and_stay_numbers(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($file, \Maatwebsite\Excel\Facades\Excel::raw(
            new ReportExport(collect([['0770', 50000]]), ['phone', 'amount'], 'T'),
            Excel::XLSX,
        ));
        // The export leaves its own binder behind, which would read every number back as text.
        Cell::setValueBinder(new DefaultValueBinder);
        $sheet = IOFactory::createReader('Xlsx')->load($file)->getActiveSheet();
        unlink($file);

        $this->assertSame(['0770', '50,000'], [$sheet->getCell('A2')->getFormattedValue(), $sheet->getCell('B2')->getFormattedValue()]);
        $this->assertEquals(50000, $sheet->getCell('B2')->getValue());
        $this->assertSame('n', $sheet->getCell('B2')->getDataType());
    }

    public function test_figures_never_include_another_market(): void
    {
        $this->scenario();
        $other = Tenant::create(['name' => 'B', 'slug' => 'market-b', 'status' => 'active']);
        $this->actingAs($this->makeOwner($other, '07700000002'));
        app(TenantManager::class)->set($other);

        $this->assertSame(0, array_sum(app(DashboardService::class)->stats()));
        $this->assertCount(0, app(DashboardService::class)->mostOverdueCustomers());

        foreach (array_keys(ReportExportService::TYPES) as $type) {
            $this->assertSame([], $this->rows($type, '2020-01-01', '2030-01-01'));
        }

        foreach (array_keys(ReportExportService::TYPES) as $type) {
            $this->get("/app/market-a/reports/{$type}/excel")->assertForbidden();
        }
    }

    /**
     * Ali: 3 x 1000 from today, plus 1000 of old debt with 300 paid today.
     * Hasan: 4 installments of 500 from 10 December, the first paid in February; then a cancelled contract that kept 1000.
     */
    private function scenario(): void
    {
        $this->contract($this->ali, 3000, 3, '2027-03-31');
        $payments = app(InstallmentPaymentService::class);

        $this->travelTo('2027-02-05 10:00:00');
        $hasan = $this->contract($this->hasan, 2000, 4, '2026-12-10', '2026-12-01');
        $payments->pay($hasan, 500);

        $this->travelTo('2027-03-02 10:00:00');
        $cancelled = $this->contract($this->hasan, 4000, 4, '2027-03-02', '2027-03-02');
        $payments->pay($cancelled, 1000);
        app(InstallmentContractService::class)->cancel($cancelled, 'x');

        $this->travelTo('2027-03-31 10:00:00');
        app(DebtLedgerService::class)->addPurchase([
            'tenant_id' => $this->market->id, 'customer_id' => $this->ali->id, 'description' => 'old',
            'quantity' => 1, 'unit_price' => 1000, 'transaction_date' => today(),
        ]);
        $payments->payLegacy($this->ali, 300);
    }

    private function rows(string $type, string $from = '2027-01-01', string $to = '2027-01-01'): array
    {
        $reports = app(ReportExportService::class);

        return $reports->query($type, ReportPeriod::between($from, $to))->get()->toBase()->map(fn ($record) => $reports->row($type, $record))->all();
    }

    private function summary(string $type, string $from = '2027-01-01', string $to = '2027-01-01'): array
    {
        return app(ReportExportService::class)->summary($type, ReportPeriod::between($from, $to));
    }

    private function contract(Customer $customer, int $price, int $count, string $firstDueDate, ?string $date = null): InstallmentContract
    {
        return app(InstallmentContractService::class)->create([
            'tenant_id' => $customer->tenant_id,
            'customer_id' => $customer->id,
            'items' => [['description' => 'TV', 'quantity' => 1, 'unit_price' => $price]],
            'installments_count' => $count,
            'contract_date' => $date ?? min($firstDueDate, '2027-01-01'),
            'first_due_date' => $firstDueDate,
        ]);
    }

    private function makeCustomer(Tenant $market, string $name, ?string $phone = null): Customer
    {
        return Customer::create(['tenant_id' => $market->id, 'name' => $name, 'phone' => $phone, 'status' => 'active']);
    }

    private function makeOwner(Tenant $market, string $phone): User
    {
        return app(UserAccountService::class)->createMarketOwner($market, ['name' => 'Owner', 'phone' => $phone], 'owner-pass', false);
    }
}
