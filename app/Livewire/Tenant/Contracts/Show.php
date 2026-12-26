<?php

namespace App\Livewire\Tenant\Contracts;

use App\Enums\PaymentMethod;
use App\Livewire\Concerns\DispatchesToast;
use App\Livewire\Tenant\Concerns\InteractsWithTenant;
use App\Models\InstallmentContract;
use App\Models\Payment;
use App\Models\Tenant;
use App\Services\InstallmentContractService;
use App\Services\InstallmentPaymentService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.tenant')]
class Show extends Component
{
    use AuthorizesRequests, DispatchesToast, InteractsWithTenant;

    public InstallmentContract $contract;

    public string $amount = '';

    public string $method = 'cash';

    public string $paid_at = '';

    public string $payment_notes = '';

    public bool $showCancelForm = false;

    public string $reason = '';

    /** "keep" the money already collected, or "reverse" it when the contract was entered by mistake. */
    public string $cancel_mode = 'keep';

    public bool $showDetailsForm = false;

    public string $guarantor_name = '';

    public string $guarantor_phone = '';

    public string $guarantor_address = '';

    public string $notes = '';

    public function mount(Tenant $tenant, InstallmentContract $contract): void
    {
        $this->mountTenant($tenant);
        abort_unless($contract->tenant_id === $tenant->id, 404);
        $this->authorize('view', $contract);

        $this->contract = $contract;
        $this->resetPaymentForm();
    }

    public function pay(InstallmentPaymentService $service): void
    {
        $this->authorize('view', $this->contract);
        $this->authorize('create', Payment::class);

        $data = $this->validate([
            'amount' => ['required', 'integer', 'min:1'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'paid_at' => ['required', 'date'],
            'payment_notes' => ['nullable', 'string', 'max:2000'],
        ], [], ['amount' => 'المبلغ', 'method' => 'طريقة الدفع', 'paid_at' => 'تاريخ الدفع', 'payment_notes' => 'الملاحظات']);

        $payment = $service->pay(
            $this->contract,
            (int) $data['amount'],
            PaymentMethod::from($data['method']),
            Carbon::parse($data['paid_at']),
            $data['payment_notes'],
        );

        $this->contract->refresh();
        $this->resetPaymentForm();
        $this->toast('تم تسجيل الدفعة '.$payment->payment_number);
    }

    public function cancelPayment(int $paymentId, InstallmentPaymentService $service): void
    {
        $payment = $this->contract->payments()->findOrFail($paymentId);
        $this->authorize('cancel', $payment);

        try {
            $service->cancel($payment);
        } catch (ValidationException $exception) {
            $this->toastError($exception->getMessage());

            return;
        }

        $this->contract->refresh();
        $this->resetPaymentForm();
        $this->toast('تم إلغاء الدفعة '.$payment->payment_number);
    }

    public function openCancelForm(): void
    {
        $this->authorize('cancel', $this->contract);
        $this->reset(['reason']);
        $this->resetValidation();
        // Nothing is left to write off on a fully paid contract, so it can only be reversed.
        $this->cancel_mode = $this->contract->isActive() ? 'keep' : 'reverse';
        $this->showCancelForm = true;
    }

    public function cancelContract(InstallmentContractService $service): void
    {
        $this->authorize('cancel', $this->contract);

        $data = $this->validate([
            'reason' => ['required', 'string', 'max:255'],
            'cancel_mode' => ['required', 'in:keep,reverse'],
        ], [], ['reason' => 'سبب الإلغاء']);

        $service->cancel($this->contract, $data['reason'], $data['cancel_mode'] === 'reverse');

        $this->contract->refresh();
        $this->showCancelForm = false;
        $this->toast('تم إلغاء العقد.');
    }

    public function openDetailsForm(): void
    {
        $this->authorize('update', $this->contract);

        foreach (['guarantor_name', 'guarantor_phone', 'guarantor_address', 'notes'] as $field) {
            $this->{$field} = (string) $this->contract->{$field};
        }

        $this->resetValidation();
        $this->showDetailsForm = true;
    }

    public function saveDetails(InstallmentContractService $service): void
    {
        $this->authorize('update', $this->contract);

        $data = $this->validate([
            'guarantor_name' => ['nullable', 'required_with:guarantor_phone,guarantor_address', 'string', 'max:255'],
            'guarantor_phone' => ['nullable', 'string', 'max:50'],
            'guarantor_address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [], ['guarantor_name' => 'اسم الكفيل', 'guarantor_phone' => 'هاتف الكفيل', 'guarantor_address' => 'عنوان الكفيل', 'notes' => 'الملاحظات']);

        $service->updateDetails($this->contract, array_map(fn (?string $value) => $value ?: null, $data));

        $this->showDetailsForm = false;
        $this->toast('تم حفظ التعديل.');
    }

    public function render()
    {
        $this->contract->load(['customer', 'items', 'installments', 'creator']);

        return view('livewire.tenant.contracts.show', [
            'payments' => $this->contract->payments()->with(['allocations.installment', 'creator'])->latest('id')->get(),
            'methods' => PaymentMethod::cases(),
        ])->layoutData(['tenant' => $this->tenant, 'header' => 'عقد '.$this->contract->contract_number]);
    }

    private function resetPaymentForm(): void
    {
        $next = $this->contract->isActive()
            ? $this->contract->installments()->get()->first(fn ($installment) => $installment->remaining() > 0)
            : null;

        $this->amount = (string) ($next?->remaining() ?? '');
        $this->method = PaymentMethod::Cash->value;
        $this->paid_at = now()->format('Y-m-d\TH:i');
        $this->payment_notes = '';
        $this->resetValidation();
    }
}
