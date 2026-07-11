<?php

namespace App\Livewire\Portal;

use App\Livewire\Tenant\Concerns\InteractsWithTenant;
use App\Models\Tenant;
use App\Services\DebtLedgerService;
use App\Support\Money;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.portal')]
class Dashboard extends Component
{
    use InteractsWithTenant;

    public function mount(Tenant $tenant): void
    {
        $this->mountTenant($tenant);
    }

    public function render(DebtLedgerService $ledger)
    {
        $customer = auth()->user()->customerProfile;

        return view('livewire.portal.dashboard', [
            'customer' => $customer,
            'balance' => Money::format($customer->balance),
            'entries' => $ledger->getStatement($customer)->take(10),
            'editHistory' => $ledger->getPurchaseEditHistory($customer, 5),
        ])->layoutData(['tenant' => $this->tenant, 'header' => 'لوحة العميل']);
    }
}
