<?php

namespace App\Livewire\Portal;

use App\Livewire\Portal\Concerns\ShowsOwnAccount;
use App\Models\Tenant;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.portal')]
class Dashboard extends Component
{
    use ShowsOwnAccount, WithPagination;

    public function mount(Tenant $tenant): void
    {
        $this->mountTenant($tenant);
    }

    public function render()
    {
        $customer = $this->customer();
        $overdue = $customer->installments()->overdue()->get(['id', 'amount', 'paid_amount']);

        return view('livewire.portal.dashboard', [
            'customer' => $customer,
            'legacyBalance' => $customer->legacyBalance(),
            'overdueAmount' => $overdue->sum(fn ($installment) => $installment->remaining()),
            'overdueCount' => $overdue->count(),
            'nextInstallment' => $customer->installments()
                ->unpaid()
                ->where('due_date', '>=', today())
                ->orderBy('due_date')
                ->orderBy('id')
                ->first(),
            'contracts' => $customer->installmentContracts()->withPaid()->latest('id')->paginate(10),
        ])->layoutData(['tenant' => $this->tenant, 'header' => 'لوحة العميل']);
    }
}
