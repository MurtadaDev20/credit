<?php

namespace App\Livewire\Tenant\Invoices;

use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Livewire\Tenant\Concerns\InteractsWithTenant;
use App\Models\Invoice;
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
        $invoices = Invoice::query()
            ->with('customer')
            ->when($this->search, fn ($q) => $q->where('invoice_number', 'like', "%{$this->search}%")
                ->orWhereHas('customer', fn ($q) => $q->where('name', 'like', "%{$this->search}%")))
            ->latest()
            ->paginate(15);

        return view('livewire.tenant.invoices.index', compact('invoices'))
            ->layoutData(['tenant' => $this->tenant, 'header' => 'الفواتير']);
    }
}
