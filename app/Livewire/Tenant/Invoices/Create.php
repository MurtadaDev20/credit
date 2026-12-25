<?php

namespace App\Livewire\Tenant\Invoices;

use App\Enums\InvoiceType;
use App\Livewire\Concerns\DispatchesToast;
use App\Livewire\Tenant\Concerns\InteractsWithTenant;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Tenant;
use App\Services\InvoiceService;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.tenant')]
class Create extends Component
{
    use DispatchesToast, InteractsWithTenant;

    public ?int $customer_id = null;

    public string $type = 'credit';

    public string $due_date = '';

    public string $discount_amount = '0';

    public string $paid_amount = '0';

    public string $notes = '';

    public array $items = [['product_id' => null, 'description' => '', 'quantity' => '1', 'unit_price' => '0', 'discount' => '0', 'tax_rate' => '0']];

    public function mount(Tenant $tenant): void
    {
        $this->mountTenant($tenant);
        $this->customer_id = request()->integer('customer') ?: null;
        $this->due_date = now()->addDays(30)->format('Y-m-d');
    }

    public function addItem(): void
    {
        $this->items[] = ['product_id' => null, 'description' => '', 'quantity' => '1', 'unit_price' => '0', 'discount' => '0', 'tax_rate' => '0'];
    }

    public function removeItem(int $index): void
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    public function updatedItems($value, $key): void
    {
        if (str_ends_with($key, 'product_id') && $value) {
            $index = (int) explode('.', $key)[0];
            $product = Product::query()->find($value);
            if ($product) {
                $this->items[$index]['description'] = $product->name;
                $this->items[$index]['unit_price'] = (string) $product->price;
            }
        }
    }

    public function save(InvoiceService $invoiceService): void
    {
        $this->validate([
            'customer_id' => ['required', Rule::exists('customers', 'id')->where('tenant_id', $this->tenant->id)],
            'type' => ['required', 'in:cash,credit,mixed'],
            'due_date' => ['nullable', 'date'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.description' => ['required', 'string'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        $invoice = $invoiceService->create([
            'tenant_id' => $this->tenant->id,
            'customer_id' => $this->customer_id,
            'type' => $this->type,
            'due_date' => in_array($this->type, ['credit', 'mixed']) ? $this->due_date : null,
            'discount_amount' => (float) $this->discount_amount,
            'paid_amount' => (float) $this->paid_amount,
            'notes' => $this->notes,
        ], collect($this->items)->map(fn ($item) => [
            'product_id' => $item['product_id'] ?: null,
            'description' => $item['description'],
            'quantity' => (float) $item['quantity'],
            'unit_price' => (float) $item['unit_price'],
            'discount' => (float) ($item['discount'] ?? 0),
            'tax_rate' => (float) ($item['tax_rate'] ?? 0),
        ])->all());

        $this->toastRedirect('تم إنشاء الفاتورة '.$invoice->invoice_number);
        $this->redirect($this->tenantRoute('tenant.invoices.show', ['invoice' => $invoice]));
    }

    public function render()
    {
        return view('livewire.tenant.invoices.create', [
            'customers' => Customer::query()->where('status', 'active')->orderBy('name')->get(),
            'products' => Product::query()->where('is_active', true)->orderBy('name')->get(),
            'types' => InvoiceType::cases(),
        ])->layoutData(['tenant' => $this->tenant, 'header' => 'فاتورة جديدة']);
    }
}
