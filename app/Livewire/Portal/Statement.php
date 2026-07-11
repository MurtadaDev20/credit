<?php

namespace App\Livewire\Portal;

use App\Livewire\Tenant\Concerns\InteractsWithTenant;
use App\Models\Tenant;
use App\Services\DebtLedgerService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.portal')]
class Statement extends Component
{
    use InteractsWithTenant;

    public function mount(Tenant $tenant): void
    {
        $this->mountTenant($tenant);
    }

    public function render(DebtLedgerService $ledger)
    {
        $customer = auth()->user()->customerProfile;

        return view('livewire.portal.statement', [
            'customer' => $customer,
            'entries' => $ledger->getStatement($customer),
            'editHistory' => $ledger->getPurchaseEditHistory($customer),
        ])->layoutData(['tenant' => $this->tenant, 'header' => 'كشف الحساب']);
    }
}
