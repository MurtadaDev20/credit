<?php

namespace App\Livewire\Tenant\Contracts;

use App\Enums\InstallmentFrequency;
use App\Enums\MarkupType;
use App\Exceptions\InvalidInstallmentPlanException;
use App\Livewire\Concerns\DispatchesToast;
use App\Livewire\Tenant\Concerns\InteractsWithTenant;
use App\Models\Customer;
use App\Models\InstallmentContract;
use App\Models\Tenant;
use App\Services\InstallmentContractService;
use App\Services\InstallmentScheduleCalculator;
use App\Support\InstallmentSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

#[Layout('layouts.tenant')]
class Create extends Component
{
    use AuthorizesRequests, DispatchesToast, InteractsWithTenant;

    private const MAX_PRICE = 1_000_000_000;

    /** Identifies this opened form, so sending it twice cannot save two contracts. */
    #[Locked]
    public string $formToken = '';

    public string $customer_id = '';

    public string $contract_date = '';

    /** @var list<array{description: string, quantity: int, unit_price: int}> Changed only by addItem() and removeItem(). */
    #[Locked]
    public array $items = [];

    public string $description = '';

    public string $quantity = '1';

    public string $unit_price = '';

    public string $markup_type = 'none';

    public string $markup_value = '';

    public string $down_payment = '';

    public string $installments_count = '12';

    public string $frequency = 'monthly';

    public string $first_due_date = '';

    public string $guarantor_name = '';

    public string $guarantor_phone = '';

    public string $guarantor_address = '';

    public string $notes = '';

    public function mount(Tenant $tenant): void
    {
        $this->mountTenant($tenant);
        $this->authorize('create', InstallmentContract::class);

        $this->formToken = (string) Str::uuid();
        $this->customer_id = (string) (request()->integer('customer') ?: '');
        $this->contract_date = today()->toDateString();
        $this->first_due_date = today()->addMonthNoOverflow()->toDateString();
    }

    public function addItem(): void
    {
        $this->authorize('create', InstallmentContract::class);

        $data = $this->validate([
            'description' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'unit_price' => ['required', 'integer', 'min:1', 'max:'.self::MAX_PRICE],
        ], [], $this->attributeNames());

        $this->items[] = [
            'description' => $data['description'],
            'quantity' => (int) $data['quantity'],
            'unit_price' => (int) $data['unit_price'],
        ];

        $this->reset(['description', 'quantity', 'unit_price']);
        $this->resetValidation('items');
    }

    public function removeItem(int $index): void
    {
        $this->authorize('create', InstallmentContract::class);

        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    public function save(InstallmentContractService $service): void
    {
        $this->authorize('create', InstallmentContract::class);

        $data = $this->validate($this->contractRules(), [
            'items.required' => 'أضف مادة واحدة على الأقل.',
        ], $this->attributeNames());

        $lock = 'contract-form:'.$this->formToken;

        if (! Cache::add($lock, true, now()->addDay())) {
            $this->toastRedirect('هذا العقد محفوظ مسبقاً.');
            $this->redirect($this->tenantRoute('tenant.contracts.index'));

            return;
        }

        try {
            $contract = $service->create([
                ...$data,
                'tenant_id' => $this->tenant->id,
                'customer_id' => (int) $data['customer_id'],
            ]);
        } catch (Throwable $exception) {
            Cache::forget($lock);

            throw $exception;
        }

        $this->toastRedirect('تم حفظ العقد '.$contract->contract_number);
        $this->redirect($this->tenantRoute('tenant.contracts.show', ['contract' => $contract]));
    }

    public function render(InstallmentScheduleCalculator $calculator)
    {
        [$schedule, $previewError] = $this->preview($calculator);

        return view('livewire.tenant.contracts.create', [
            'customers' => Customer::query()->orderBy('name')->get(['id', 'name', 'phone']),
            'markupTypes' => MarkupType::cases(),
            'frequencies' => InstallmentFrequency::cases(),
            'cashPrice' => $this->cashPrice(),
            'schedule' => $schedule,
            'previewError' => $previewError,
        ])->layoutData(['tenant' => $this->tenant, 'header' => 'عقد أقساط جديد']);
    }

    /**
     * For display only: save() sends the raw inputs and the service calculates everything again.
     *
     * @return array{?InstallmentSchedule, ?string}
     */
    private function preview(InstallmentScheduleCalculator $calculator): array
    {
        if ($this->items === []) {
            return [null, null];
        }

        $rules = collect($this->contractRules())->only([
            'items', 'items.*.quantity', 'items.*.unit_price', 'markup_type', 'markup_value', 'down_payment',
            'installments_count', 'frequency', 'contract_date', 'first_due_date',
        ])->all();
        $validator = Validator::make($this->all(), $rules, [], $this->attributeNames());

        if ($validator->fails()) {
            return [null, $validator->errors()->first()];
        }

        try {
            return [$calculator->calculate(
                cashPrice: $this->cashPrice(),
                markupType: MarkupType::from($this->markup_type),
                markupValue: $this->markup_type === MarkupType::None->value ? 0 : (float) $this->markup_value,
                downPayment: (int) $this->down_payment,
                installmentsCount: (int) $this->installments_count,
                frequency: InstallmentFrequency::from($this->frequency),
                contractDate: CarbonImmutable::parse($this->contract_date),
                firstDueDate: CarbonImmutable::parse($this->first_due_date),
            ), null];
        } catch (InvalidInstallmentPlanException $exception) {
            return [null, $exception->getMessage()];
        }
    }

    private function cashPrice(): int
    {
        return array_sum(array_map(
            fn ($item) => (int) ($item['quantity'] ?? 0) * (int) ($item['unit_price'] ?? 0),
            $this->items,
        ));
    }

    private function contractRules(): array
    {
        return [
            'customer_id' => [
                'required',
                'integer',
                Rule::exists('customers', 'id')->where('tenant_id', $this->tenant->id)->whereNull('deleted_at'),
            ],
            'contract_date' => ['required', 'date_format:Y-m-d'],
            'items' => ['required', 'array', 'max:100'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'items.*.unit_price' => ['required', 'integer', 'min:1', 'max:'.self::MAX_PRICE],
            'markup_type' => ['required', Rule::enum(MarkupType::class)],
            'markup_value' => [
                Rule::requiredIf($this->markup_type !== MarkupType::None->value),
                'nullable',
                'numeric',
                'min:0',
                'max:'.($this->markup_type === MarkupType::Percent->value ? 1000 : self::MAX_PRICE),
            ],
            'down_payment' => ['nullable', 'integer', 'min:0'],
            'installments_count' => ['required', 'integer', 'min:1', 'max:'.InstallmentScheduleCalculator::MAX_INSTALLMENTS],
            'frequency' => ['required', Rule::enum(InstallmentFrequency::class)],
            'first_due_date' => ['required', 'date_format:Y-m-d'],
            'guarantor_name' => ['nullable', 'required_with:guarantor_phone,guarantor_address', 'string', 'max:255'],
            'guarantor_phone' => ['nullable', 'string', 'max:50'],
            'guarantor_address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    private function attributeNames(): array
    {
        return [
            'customer_id' => 'العميل',
            'contract_date' => 'تاريخ العقد',
            'items' => 'المواد',
            'description' => 'وصف المادة',
            'quantity' => 'الكمية',
            'unit_price' => 'السعر',
            'items.*.description' => 'وصف المادة',
            'items.*.quantity' => 'الكمية',
            'items.*.unit_price' => 'السعر',
            'markup_type' => 'نوع الزيادة',
            'markup_value' => 'الزيادة',
            'down_payment' => 'المقدمة',
            'installments_count' => 'عدد الأقساط',
            'frequency' => 'الدورية',
            'first_due_date' => 'تاريخ أول قسط',
            'guarantor_name' => 'اسم الكفيل',
            'guarantor_phone' => 'هاتف الكفيل',
            'guarantor_address' => 'عنوان الكفيل',
            'notes' => 'الملاحظات',
        ];
    }
}
