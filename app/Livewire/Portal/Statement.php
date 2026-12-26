<?php

namespace App\Livewire\Portal;

use App\Livewire\Portal\Concerns\ShowsOwnAccount;
use App\Models\Tenant;
use App\Services\DebtLedgerService;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.portal')]
class Statement extends Component
{
    use ShowsOwnAccount, WithPagination;

    public function mount(Tenant $tenant): void
    {
        $this->mountTenant($tenant);
    }

    public function render(DebtLedgerService $ledger)
    {
        $customer = $this->customer();

        return view('livewire.portal.statement', [
            'entries' => $customer->ledgerEntries()->orderByDesc('created_at')->orderByDesc('id')->paginate(15),
            'editHistory' => $ledger->getPurchaseEditHistory($customer),
        ])->layoutData(['tenant' => $this->tenant, 'header' => 'كشف الحساب']);
    }
}
