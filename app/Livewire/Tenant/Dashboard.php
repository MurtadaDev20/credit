<?php

namespace App\Livewire\Tenant;

use App\Livewire\Tenant\Concerns\InteractsWithTenant;
use App\Models\InstallmentContract;
use App\Models\Tenant;
use App\Services\DashboardService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.tenant')]
class Dashboard extends Component
{
    use AuthorizesRequests, InteractsWithTenant;

    public function mount(Tenant $tenant): void
    {
        $this->mountTenant($tenant);
    }

    public function render(DashboardService $dashboard)
    {
        $this->authorize('viewAny', InstallmentContract::class);

        return view('livewire.tenant.dashboard', [
            'stats' => $dashboard->stats(),
            'overdueCustomers' => $dashboard->mostOverdueCustomers(),
            'monthlyCollections' => $dashboard->monthlyCollections(),
        ])->layoutData([
            'tenant' => $this->tenant,
            'header' => 'لوحة التحكم',
        ]);
    }
}
