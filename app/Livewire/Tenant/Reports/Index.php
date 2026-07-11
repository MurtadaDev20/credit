<?php

namespace App\Livewire\Tenant\Reports;

use App\Livewire\Tenant\Concerns\InteractsWithTenant;
use App\Models\Tenant;
use App\Services\ReportExportService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.tenant')]
class Index extends Component
{
    use InteractsWithTenant;

    public string $tab = 'debts';

    public function mount(Tenant $tenant): void
    {
        $this->mountTenant($tenant);
    }

    public function render(ReportExportService $exportService)
    {
        $headings = $exportService->headings($this->tab);
        $rows = $exportService->data($this->tab);

        return view('livewire.tenant.reports.index', compact('headings', 'rows'))
            ->layoutData(['tenant' => $this->tenant, 'header' => 'التقارير']);
    }
}
