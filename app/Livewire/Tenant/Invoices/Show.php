<?php

namespace App\Livewire\Tenant\Invoices;

use App\Enums\InvoiceStatus;
use App\Livewire\Concerns\DispatchesToast;
use App\Livewire\Tenant\Concerns\InteractsWithTenant;
use App\Models\Invoice;
use App\Models\Tenant;
use App\Services\InvoiceService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.tenant')]
class Show extends Component
{
    use DispatchesToast, InteractsWithTenant;

    public Invoice $invoice;

    public function mount(Tenant $tenant, Invoice $invoice): void
    {
        $this->mountTenant($tenant);
        $this->invoice = $invoice->load(['customer', 'items', 'issuer']);
    }

    public function cancel(InvoiceService $service): void
    {
        if ($this->invoice->status !== InvoiceStatus::Confirmed) {
            return;
        }
        $service->cancel($this->invoice);
        $this->invoice->refresh();
        $this->toast('تم إلغاء الفاتورة.');
    }

    public function render()
    {
        return view('livewire.tenant.invoices.show')
            ->layoutData(['tenant' => $this->tenant, 'header' => 'فاتورة '.$this->invoice->invoice_number]);
    }
}
