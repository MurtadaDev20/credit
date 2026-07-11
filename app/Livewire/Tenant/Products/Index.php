<?php

namespace App\Livewire\Tenant\Products;

use App\Livewire\Tenant\Concerns\InteractsWithTenant;
use App\Models\Product;
use App\Models\Tenant;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.tenant')]
class Index extends Component
{
    use InteractsWithTenant, WithPagination;

    #[Url]
    public string $search = '';

    public function mount(Tenant $tenant): void
    {
        $this->mountTenant($tenant);
    }

    public function render()
    {
        $products = Product::query()
            ->when($this->search, fn ($q) => $q->where('name', 'like', "%{$this->search}%"))
            ->latest()
            ->paginate(15);

        return view('livewire.tenant.products.index', compact('products'))
            ->layoutData(['tenant' => $this->tenant, 'header' => 'المنتجات']);
    }
}
