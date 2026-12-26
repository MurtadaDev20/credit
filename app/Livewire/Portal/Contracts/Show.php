<?php

namespace App\Livewire\Portal\Contracts;

use App\Livewire\Portal\Concerns\ShowsOwnAccount;
use App\Models\InstallmentContract;
use App\Models\Tenant;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.portal')]
class Show extends Component
{
    use AuthorizesRequests, ShowsOwnAccount;

    #[Locked]
    public int $contractId;

    public function mount(Tenant $tenant, InstallmentContract $contract): void
    {
        $this->mountTenant($tenant);
        $this->contractId = $contract->id;
    }

    public function render()
    {
        $contract = InstallmentContract::query()->with(['items', 'installments'])->findOrFail($this->contractId);
        $this->authorize('viewOwn', $contract);

        return view('livewire.portal.contracts.show', [
            'contract' => $contract,
            'payments' => $contract->payments()->latest('paid_at')->latest('id')->get(),
        ])->layoutData(['tenant' => $this->tenant, 'header' => 'العقد '.$contract->contract_number]);
    }
}
