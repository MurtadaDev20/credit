<?php

namespace App\Livewire\Tenant\Payments;

use App\Enums\PaymentMethod;
use App\Livewire\Concerns\DispatchesToast;
use App\Livewire\Tenant\Concerns\InteractsWithTenant;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Tenant;
use App\Services\PaymentService;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.tenant')]
class Create extends Component
{
    use DispatchesToast, InteractsWithTenant;

    public ?int $customer_id = null;

    public ?int $invoice_id = null;

    public string $amount = '0';

    public string $method = 'cash';

    public string $reference = '';

    public string $notes = '';

    public string $paid_at = '';

    public function mount(Tenant $tenant): void
    {
        $this->mountTenant($tenant);
        $this->customer_id = request()->integer('customer') ?: null;
        $this->invoice_id = request()->integer('invoice') ?: null;
        $this->paid_at = now()->format('Y-m-d\TH:i');

        if ($this->invoice_id) {
            $invoice = Invoice::query()->find($this->invoice_id);
            if ($invoice) {
                $this->amount = (string) $invoice->remaining_amount;
                $this->customer_id = $invoice->customer_id;
            }
        }
    }

    public function save(PaymentService $paymentService): void
    {
        $this->validate([
            'customer_id' => ['required', Rule::exists('customers', 'id')->where('tenant_id', $this->tenant->id)],
            'invoice_id' => ['nullable', Rule::exists('invoices', 'id')->where('tenant_id', $this->tenant->id)],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', 'in:cash,bank_transfer,check,card'],
            'paid_at' => ['required', 'date'],
        ]);

        $payment = $paymentService->create([
            'tenant_id' => $this->tenant->id,
            'customer_id' => $this->customer_id,
            'invoice_id' => $this->invoice_id,
            'amount' => (float) $this->amount,
            'method' => $this->method,
            'reference' => $this->reference,
            'notes' => $this->notes,
            'paid_at' => $this->paid_at,
        ]);

        $this->toastRedirect('تم تسجيل الدفعة '.$payment->payment_number);
        $this->redirect($this->tenantRoute('tenant.payments.index'));
    }

    public function render()
    {
        return view('livewire.tenant.payments.create', [
            'customers' => Customer::query()->orderBy('name')->get(),
            'invoices' => Invoice::query()->where('remaining_amount', '>', 0)->with('customer')->get(),
            'methods' => PaymentMethod::cases(),
        ])->layoutData(['tenant' => $this->tenant, 'header' => 'تسجيل دفعة']);
    }
}
