<?php

namespace App\Livewire\Tenant;

use App\Livewire\Tenant\Concerns\InteractsWithTenant;
use App\Models\InstallmentContract;
use App\Models\Tenant;
use App\Services\DashboardService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Gate;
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

        $showTotals = Gate::allows('viewReports', InstallmentContract::class);

        return view('livewire.tenant.dashboard', [
            'showTotals' => $showTotals,
            'stats' => $dashboard->stats(),
            'overdueCustomers' => $dashboard->mostOverdueCustomers(),
            'monthlyCollections' => $showTotals ? $dashboard->monthlyCollections() : [],
        ])->layoutData([
            'tenant' => $this->tenant,
            'header' => 'لوحة التحكم',
        ]);
    }
}
