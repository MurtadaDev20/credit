<?php

namespace App\Livewire\Tenant\Payments;

use App\Enums\ContractStatus;
use App\Enums\PaymentMethod;
use App\Livewire\Concerns\DispatchesToast;
use App\Livewire\Tenant\Concerns\InteractsWithTenant;
use App\Models\Customer;
use App\Models\InstallmentContract;
use App\Models\Payment;
use App\Models\Tenant;
use App\Services\InstallmentPaymentService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.tenant')]
class Create extends Component
{
    use AuthorizesRequests, DispatchesToast, InteractsWithTenant;

    public const LEGACY = 'legacy';

    public string $customer_id = '';

    /** A contract id, or "legacy" for the customer's old open debt. */
    public string $target = '';

    public string $amount = '';

    public string $method = 'cash';

    public string $reference = '';

    public string $notes = '';

    public string $paid_at = '';

    public function mount(Tenant $tenant): void
    {
        $this->mountTenant($tenant);
        $this->authorize('create', Payment::class);
        $this->customer_id = (string) (request()->integer('customer') ?: '');
        $this->target = (string) (request()->integer('contract') ?: '');
        $this->paid_at = now()->format('Y-m-d\TH:i');
    }

    public function updatedCustomerId(): void
    {
        $this->reset(['target', 'amount']);
        $this->resetValidation();
    }

    public function save(InstallmentPaymentService $service): void
    {
        $this->authorize('create', Payment::class);

        $data = $this->validate([
            'customer_id' => ['required', 'integer', Rule::exists('customers', 'id')->where('tenant_id', $this->tenant->id)],
            'target' => [
                'required',
                Rule::when($this->target !== self::LEGACY, [
                    'integer',
                    Rule::exists('installment_contracts', 'id')
                        ->where('tenant_id', $this->tenant->id)
                        ->where('customer_id', (int) $this->customer_id),
                ]),
            ],
            'amount' => ['required', 'integer', 'min:1'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'paid_at' => ['required', 'date'],
        ], [], [
            'customer_id' => 'العميل',
            'target' => 'العقد',
            'amount' => 'المبلغ',
            'paid_at' => 'تاريخ الدفع',
        ]);

        $details = [
            'amount' => (int) $data['amount'],
            'method' => PaymentMethod::from($data['method']),
            'paidAt' => Carbon::parse($data['paid_at']),
            'notes' => $data['notes'],
            'reference' => $data['reference'],
        ];

        $payment = $data['target'] === self::LEGACY
            ? $service->payLegacy(Customer::query()->findOrFail($data['customer_id']), ...$details)
            : $service->pay(InstallmentContract::query()->findOrFail($data['target']), ...$details);

        $this->toastRedirect('تم تسجيل الدفعة '.$payment->payment_number);
        $this->redirect($this->tenantRoute('tenant.payments.index'));
    }

    public function render()
    {
        $customer = $this->customer_id !== '' ? Customer::query()->find($this->customer_id) : null;

        return view('livewire.tenant.payments.create', [
            'customers' => Customer::query()->orderBy('name')->get(),
            'customer' => $customer,
            'legacyBalance' => $customer?->legacyBalance() ?? 0,
            'contracts' => $customer
                ? $customer->installmentContracts()
                    ->where('status', ContractStatus::Active)
                    ->with('installments')
                    ->oldest('id')
                    ->get()
                : collect(),
            'methods' => PaymentMethod::cases(),
        ])->layoutData(['tenant' => $this->tenant, 'header' => 'تسجيل دفعة']);
    }
}
