<?php

namespace App\Livewire\Tenant;

use App\Livewire\Tenant\Concerns\InteractsWithTenant;
use App\Models\Tenant;
use App\Services\DashboardService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.tenant')]
class Dashboard extends Component
{
    use InteractsWithTenant;

    public function mount(Tenant $tenant): void
    {
        $this->mountTenant($tenant);
    }

    public function render(DashboardService $dashboard)
    {
        return view('livewire.tenant.dashboard', [
            'stats' => $dashboard->stats(),
            'topDebtors' => $dashboard->topDebtors(),
            'monthlyDebt' => $dashboard->monthlyDebt(),
            'recentDebts' => $dashboard->recentDebts(),
        ])->layoutData([
            'tenant' => $this->tenant,
            'header' => 'لوحة التحكم',
        ]);
    }
}
