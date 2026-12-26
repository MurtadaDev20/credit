<?php

namespace App\Livewire\Tenant\Customers;

use App\Livewire\Concerns\DispatchesToast;
use App\Livewire\Tenant\Concerns\InteractsWithTenant;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Tenant;
use App\Services\DebtLedgerService;
use App\Services\InstallmentPaymentService;
use App\Services\UserAccountService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.tenant')]
class Show extends Component
{
    use AuthorizesRequests, DispatchesToast, InteractsWithTenant, WithPagination;

    public Customer $customer;

    public bool $showEditHistory = false;

    public string $payment_amount = '';

    public string $payment_notes = '';

    /** Shown once to the market so it can be given to the customer; it is not stored as text anywhere. */
    #[Locked]
    public string $newPassword = '';

    public function mount(Tenant $tenant, Customer $customer): void
    {
        $this->mountTenant($tenant);
        $this->authorize('view', $customer);
        $this->customer = $customer->refresh();
    }

    public function toggleEditHistory(): void
    {
        $this->authorize('view', $this->customer);
        $this->showEditHistory = ! $this->showEditHistory;
    }

    public function resetPassword(UserAccountService $accounts): void
    {
        $this->authorize('resetPassword', $this->customer);

        $user = $this->customer->user;
        abort_unless($user?->isCustomer() && $user->tenant_id === $this->customer->tenant_id, 404);

        $this->newPassword = $accounts->resetCustomerPassword($user);
    }

    /** Pays the old open debt only; contracts are paid from their own page. */
    public function addPayment(InstallmentPaymentService $service): void
    {
        $this->authorize('view', $this->customer);
        $this->authorize('create', Payment::class);

        $data = $this->validate([
            'payment_amount' => ['required', 'integer', 'min:1'],
            'payment_notes' => ['nullable', 'string', 'max:2000'],
        ], [], [
            'payment_amount' => 'المبلغ',
            'payment_notes' => 'الملاحظات',
        ]);

        try {
            $service->payLegacy($this->customer, (int) $data['payment_amount'], notes: $data['payment_notes']);
        } catch (ValidationException $exception) {
            $message = $exception->validator->errors()->first();

            $this->toastError($message);
            throw ValidationException::withMessages(['payment_amount' => $message]);
        }

        $this->customer->refresh();
        $this->reset(['payment_amount', 'payment_notes']);
        $this->resetPage();
        $this->toast('تم تسجيل الدفعة بنجاح.');
    }

    public function render(DebtLedgerService $ledger)
    {
        $overdue = $this->customer->installments()->overdue()->get(['id', 'amount', 'paid_amount']);

        return view('livewire.tenant.customers.show', [
            'isNewCustomer' => session('new_customer_id') === $this->customer->id,
            'tempPassword' => session('customer_temp_password'),
            'legacyBalance' => $this->customer->legacyBalance(),
            'overdueAmount' => $overdue->sum(fn ($installment) => $installment->remaining()),
            'overdueCount' => $overdue->count(),
            'nextInstallment' => $this->customer->installments()
                ->unpaid()
                ->where('due_date', '>=', today())
                ->orderBy('due_date')
                ->orderBy('id')
                ->first(),
            'contracts' => $this->customer->installmentContracts()
                ->withPaid()
                ->latest('id')
                ->paginate(5, pageName: 'contracts'),
            'entries' => $this->customer->ledgerEntries()
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate(15),
            'editHistory' => $this->showEditHistory ? $ledger->getPurchaseEditHistory($this->customer) : collect(),
        ])->layoutData([
            'tenant' => $this->tenant,
            'header' => 'كشف حساب — '.$this->customer->name,
        ]);
    }
}
