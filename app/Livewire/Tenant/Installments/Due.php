<?php

namespace App\Livewire\Tenant\Installments;

use App\Livewire\Tenant\Concerns\InteractsWithTenant;
use App\Models\Installment;
use App\Models\InstallmentContract;
use App\Models\Tenant;
use App\Support\Money;
use App\Support\WhatsApp;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.tenant')]
class Due extends Component
{
    use AuthorizesRequests, InteractsWithTenant, WithPagination;

    public const TABS = ['today' => 'اليوم', 'week' => 'هذا الأسبوع', 'overdue' => 'متأخرة'];

    #[Url]
    public string $tab = 'today';

    #[Url]
    public string $search = '';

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

        $totals = $this->installments()->toBase()->selectRaw('count(*) as count, coalesce(sum(amount - paid_amount), 0) as amount')->first();

        return view('livewire.tenant.installments.due', [
            'installments' => $this->installments()
                ->with(['customer', 'contract'])
                ->orderBy('due_date')
                ->orderBy('id')
                ->paginate(15),
            'tabs' => self::TABS,
            'count' => (int) $totals->count,
            'amount' => (int) $totals->amount,
        ])->layoutData(['tenant' => $this->tenant, 'header' => 'الأقساط المستحقة']);
    }

    public function reminderLink(Installment $installment): ?string
    {
        return WhatsApp::link($installment->customer->phone, sprintf(
            "السلام عليكم %s،\nنذكركم بالقسط رقم %d من العقد %s بمبلغ %s، المستحق بتاريخ %s.\nمع الشكر، %s",
            $installment->customer->name,
            $installment->number,
            $installment->contract->contract_number,
            Money::format($installment->remaining()),
            $installment->due_date->format('Y-m-d'),
            $this->tenant->name,
        ));
    }

    /** @return Builder<Installment> */
    private function installments(): Builder
    {
        return Installment::query()
            ->unpaid()
            ->when($this->search, fn ($query) => $query->whereHas('customer', fn ($customer) => $customer
                ->where(fn ($customer) => $customer
                    ->where('name', 'like', "%{$this->search}%")
                    ->orWhere('phone', 'like', "%{$this->search}%"))))
            ->when(true, fn ($query) => match ($this->tab) {
                'overdue' => $query->overdue(),
                'week' => $query->dueBetween(today(), today()->addDays(6)),
                default => $query->dueBetween(today(), today()),
            });
    }
}
