<?php

namespace App\Livewire\Tenant\Customers;

use App\Livewire\Concerns\DispatchesToast;
use App\Livewire\Tenant\Concerns\InteractsWithTenant;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\DebtTransaction;
use App\Models\Tenant;
use App\Services\DebtLedgerService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.tenant')]
class Show extends Component
{
    use AuthorizesRequests, DispatchesToast, InteractsWithTenant;

    public Customer $customer;

    public int $displayBalance = 0;

    /** @var array<int, array{description: string, quantity: string, unit_price: string, total: int}> */
    public array $items = [];

    public string $description = '';

    public string $quantity = '1';

    public string $unit_price = '';

    public string $purchase_notes = '';

    public ?int $editingTransactionId = null;

    public string $edit_description = '';

    public string $edit_quantity = '1';

    public string $edit_unit_price = '';

    public string $edit_notes = '';

    public bool $showEditHistory = false;

    public string $payment_amount = '';

    public string $payment_notes = '';

    public function mount(Tenant $tenant, Customer $customer): void
    {
        $this->mountTenant($tenant);
        $this->authorize('view', $customer);
        $this->loadCustomer($customer);
    }

    protected function loadCustomer(Customer $customer): void
    {
        $this->customer = Customer::query()
            ->whereKey($customer->getKey())
            ->with([
                'ledgerEntries' => fn ($q) => $q->orderByDesc('created_at'),
                'debtTransactions' => fn ($q) => $q->orderByDesc('transaction_date'),
                'user',
            ])
            ->firstOrFail();

        $this->displayBalance = (int) $this->customer->balance;
    }

    #[Computed]
    public function lineTotal(): int
    {
        if ($this->unit_price === '' || $this->quantity === '') {
            return 0;
        }

        return (int) $this->quantity * (int) $this->unit_price;
    }

    #[Computed]
    public function cartTotal(): int
    {
        return (int) collect($this->items)->sum('total');
    }

    public function addItem(): void
    {
        $data = $this->validate([
            'description' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'integer', 'min:1'],
            'unit_price' => ['required', 'numeric', 'min:1'],
        ], [], [
            'description' => 'الوصف',
            'quantity' => 'الكمية',
            'unit_price' => 'السعر',
        ]);

        $this->items[] = [
            'description' => $data['description'],
            'quantity' => (string) ((int) $data['quantity']),
            'unit_price' => (string) ((int) $data['unit_price']),
            'total' => (int) ((int) $data['quantity'] * (int) $data['unit_price']),
        ];

        $this->reset(['description', 'unit_price']);
        $this->quantity = '1';
    }

    public function removeItem(int $index): void
    {
        if (! isset($this->items[$index])) {
            return;
        }

        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    public function submitPurchases(DebtLedgerService $service): void
    {
        $this->authorize('create', \App\Models\DebtTransaction::class);

        if ($this->items === []) {
            $this->toastError('أضف منتجاً واحداً على الأقل قبل الحفظ.');

            return;
        }

        DB::transaction(function () use ($service) {
            foreach ($this->items as $item) {
                $service->addPurchase([
                    'tenant_id' => $this->tenant->id,
                    'customer_id' => $this->customer->id,
                    'description' => $item['description'],
                    'quantity' => $item['quantity'],
                    'unit_price' => (int) $item['unit_price'],
                    'transaction_date' => now()->toDateString(),
                    'notes' => $this->purchase_notes ?: null,
                ]);
            }
        });

        $count = count($this->items);
        $this->loadCustomer($this->customer);
        $this->items = [];
        $this->reset(['description', 'unit_price', 'purchase_notes']);
        $this->quantity = '1';
        $this->toast("تم تسجيل {$count} منتج في الكشف بنجاح.");
    }

    public function startEditPurchase(int $transactionId): void
    {
        $transaction = DebtTransaction::query()
            ->where('customer_id', $this->customer->id)
            ->findOrFail($transactionId);

        $this->authorize('update', $transaction);

        $this->editingTransactionId = $transaction->id;
        $this->edit_description = $transaction->description;
        $this->edit_quantity = (string) ((int) $transaction->quantity);
        $this->edit_unit_price = (string) ((int) $transaction->unit_price);
        $this->edit_notes = (string) ($transaction->notes ?? '');
    }

    public function cancelEditPurchase(): void
    {
        $this->editingTransactionId = null;
        $this->reset(['edit_description', 'edit_quantity', 'edit_unit_price', 'edit_notes']);
        $this->edit_quantity = '1';
    }

    public function saveEditPurchase(DebtLedgerService $service): void
    {
        if (! $this->editingTransactionId) {
            return;
        }

        $transaction = DebtTransaction::query()
            ->where('customer_id', $this->customer->id)
            ->findOrFail($this->editingTransactionId);

        $this->authorize('update', $transaction);

        $data = $this->validate([
            'edit_description' => ['required', 'string', 'max:255'],
            'edit_quantity' => ['required', 'integer', 'min:1'],
            'edit_unit_price' => ['required', 'numeric', 'min:1'],
            'edit_notes' => ['nullable', 'string'],
        ], [], [
            'edit_description' => 'الوصف',
            'edit_quantity' => 'الكمية',
            'edit_unit_price' => 'السعر',
            'edit_notes' => 'الملاحظات',
        ]);

        $service->updatePurchase($transaction, [
            'description' => $data['edit_description'],
            'quantity' => (int) $data['edit_quantity'],
            'unit_price' => (int) $data['edit_unit_price'],
            'notes' => $data['edit_notes'] ?: null,
        ]);

        $this->cancelEditPurchase();
        $this->loadCustomer($this->customer);
        $this->toast('تم تعديل الشراء وتسجيل التعديل في السجل.');
    }

    public function toggleEditHistory(): void
    {
        $this->showEditHistory = ! $this->showEditHistory;
    }

    public function addPayment(DebtLedgerService $service): void
    {
        $this->authorize('create', \App\Models\Payment::class);

        $this->loadCustomer($this->customer);

        $data = $this->validate([
            'payment_amount' => ['required', 'numeric', 'min:1'],
            'payment_notes' => ['nullable', 'string'],
        ], [], [
            'payment_amount' => 'المبلغ',
        ]);

        $amount = (int) $data['payment_amount'];

        if ($this->displayBalance <= 0) {
            $message = 'لا يوجد رصيد متبقي لتسجيل دفعة.';

            $this->toastError($message);
            throw ValidationException::withMessages([
                'payment_amount' => $message,
            ]);
        }

        if ($amount > $this->displayBalance) {
            $message = 'المبلغ ('.number_format($amount, 0).' د.ع) أكبر من الرصيد المتبقي ('.number_format($this->displayBalance, 0).' د.ع).';

            $this->toastError($message);
            throw ValidationException::withMessages([
                'payment_amount' => $message,
            ]);
        }

        $service->addPayment([
            'tenant_id' => $this->tenant->id,
            'customer_id' => $this->customer->id,
            'amount' => $amount,
            'method' => 'cash',
            'notes' => $data['payment_notes'],
            'paid_at' => now(),
        ]);

        $this->loadCustomer($this->customer);
        $this->reset(['payment_amount', 'payment_notes']);
        $this->toast('تم تسجيل الدفعة بنجاح.');
    }

    public function render()
    {
        $purchaseIds = DebtTransaction::query()
            ->where('customer_id', $this->customer->id)
            ->pluck('id');

        $editHistory = ActivityLog::query()
            ->where('action', 'debt.purchase.updated')
            ->where('subject_type', (new DebtTransaction)->getMorphClass())
            ->whereIn('subject_id', $purchaseIds)
            ->with('user')
            ->latest()
            ->limit(50)
            ->get();

        return view('livewire.tenant.customers.show', [
            'isNewCustomer' => session('new_customer_id') === $this->customer->id,
            'tempPassword' => session('customer_temp_password'),
            'editHistory' => $editHistory,
            'purchases' => $this->customer->debtTransactions,
        ])->layoutData([
            'tenant' => $this->tenant,
            'header' => 'كشف حساب — '.$this->customer->name,
        ]);
    }
}
