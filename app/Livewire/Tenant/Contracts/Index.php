<?php

namespace App\Livewire\Tenant\Contracts;

use App\Enums\ContractStatus;
use App\Livewire\Tenant\Concerns\InteractsWithTenant;
use App\Models\InstallmentContract;
use App\Models\Tenant;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.tenant')]
class Index extends Component
{
    use AuthorizesRequests, InteractsWithTenant, WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $status = '';

    public function mount(Tenant $tenant): void
    {
        $this->mountTenant($tenant);
        $this->authorize('viewAny', InstallmentContract::class);
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $this->authorize('viewAny', InstallmentContract::class);

        $contracts = InstallmentContract::query()
            ->with('customer')
            ->withPaid()
            ->when(ContractStatus::tryFrom($this->status), fn ($query, $status) => $query->where('status', $status))
            ->when($this->search, fn ($query) => $query->where(fn ($query) => $query
                ->where('contract_number', 'like', "%{$this->search}%")
                ->orWhereHas('customer', fn ($customer) => $customer
                    ->where(fn ($customer) => $customer
                        ->where('name', 'like', "%{$this->search}%")
                        ->orWhere('phone', 'like', "%{$this->search}%")))))
            ->latest('id')
            ->paginate(15);

        return view('livewire.tenant.contracts.index', [
            'contracts' => $contracts,
            'statuses' => ContractStatus::cases(),
        ])->layoutData(['tenant' => $this->tenant, 'header' => 'العقود']);
    }
}
