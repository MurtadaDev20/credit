<?php

namespace App\Livewire\Tenant\Products;

use App\Livewire\Concerns\DispatchesToast;
use App\Livewire\Tenant\Concerns\InteractsWithTenant;
use App\Models\Product;
use App\Models\Tenant;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.tenant')]
class Form extends Component
{
    use DispatchesToast, InteractsWithTenant;

    public ?Product $product = null;

    public string $name = '';

    public string $sku = '';

    public string $price = '0';

    public string $cost = '0';

    public string $unit = 'قطعة';

    public string $stock = '0';

    public bool $is_active = true;

    public function mount(Tenant $tenant, ?Product $product = null): void
    {
        $this->mountTenant($tenant);
        $this->product = $product;

        if ($product) {
            $this->name = $product->name;
            $this->sku = $product->sku ?? '';
            $this->price = (string) $product->price;
            $this->cost = (string) $product->cost;
            $this->unit = $product->unit;
            $this->stock = (string) $product->stock;
            $this->is_active = $product->is_active;
        }
    }

    public function save(): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'unit' => ['required', 'string'],
            'stock' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['boolean'],
        ]);

        $data['tenant_id'] = $this->tenant->id;

        if ($this->product) {
            $this->product->update($data);
            $this->toastRedirect('تم تحديث المنتج.');
        } else {
            Product::query()->create($data);
            $this->toastRedirect('تم إضافة المنتج.');
        }

        $this->redirect($this->tenantRoute('tenant.products.index'));
    }

    public function render()
    {
        return view('livewire.tenant.products.form')
            ->layoutData(['tenant' => $this->tenant, 'header' => $this->product ? 'تعديل منتج' : 'إضافة منتج']);
    }
}
