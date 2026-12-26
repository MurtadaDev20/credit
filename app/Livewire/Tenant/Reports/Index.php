<?php

namespace App\Livewire\Tenant\Reports;

use App\Livewire\Tenant\Concerns\InteractsWithTenant;
use App\Models\InstallmentContract;
use App\Models\Tenant;
use App\Services\ReportExportService;
use App\Support\ReportPeriod;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.tenant')]
class Index extends Component
{
    use AuthorizesRequests, InteractsWithTenant, WithPagination;

    #[Url]
    public string $tab = 'due';

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    public function mount(Tenant $tenant): void
    {
        $this->mountTenant($tenant);

        $month = ReportPeriod::currentMonth();
        $this->from = $this->from ?: $month->from->toDateString();
        $this->to = $this->to ?: $month->to->toDateString();
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render(ReportExportService $reports)
    {
        $this->authorize('viewReports', InstallmentContract::class);

        $type = isset(ReportExportService::TYPES[$this->tab]) ? $this->tab : 'due';
        $usesPeriod = $reports->usesPeriod($type);
        $error = $usesPeriod
            ? Validator::make(['from' => $this->from, 'to' => $this->to], ReportPeriod::rules(), [], ReportPeriod::attributes())->errors()->first()
            : '';
        $period = $usesPeriod && $error === '' ? ReportPeriod::between($this->from, $this->to) : ReportPeriod::currentMonth();

        return view('livewire.tenant.reports.index', [
            'types' => ReportExportService::TYPES,
            'type' => $type,
            'usesPeriod' => $usesPeriod,
            'periodError' => $error,
            'headings' => $reports->headings($type),
            'rows' => $error === ''
                ? $reports->query($type, $period)->paginate(25)->through(fn ($record) => $reports->displayRow($type, $record))
                : null,
            'summary' => $error === '' ? $reports->summary($type, $period) : [],
            'exportParameters' => ['tenant' => $this->tenant, 'type' => $type, ...($usesPeriod ? ['from' => $this->from, 'to' => $this->to] : [])],
        ])->layoutData(['tenant' => $this->tenant, 'header' => 'التقارير']);
    }
}
