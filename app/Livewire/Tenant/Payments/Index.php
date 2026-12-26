<?php

namespace App\Livewire\Tenant\Payments;

use App\Livewire\Tenant\Concerns\InteractsWithTenant;
use App\Models\Payment;
use App\Models\Tenant;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.tenant')]
class Index extends Component
{
    use InteractsWithTenant, WithPagination;

    public function mount(Tenant $tenant): void
    {
        $this->mountTenant($tenant);
    }

    public function render()
    {
        $payments = Payment::query()->with(['customer', 'contract', 'creator'])->latest('paid_at')->latest('id')->paginate(15);

        return view('livewire.tenant.payments.index', compact('payments'))
            ->layoutData(['tenant' => $this->tenant, 'header' => 'المدفوعات']);
    }
}
