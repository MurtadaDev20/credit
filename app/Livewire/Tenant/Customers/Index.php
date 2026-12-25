<?php

namespace App\Livewire\Tenant\Customers;

use App\Enums\CustomerStatus;
use App\Livewire\Concerns\DispatchesToast;
use App\Livewire\Tenant\Concerns\InteractsWithTenant;
use App\Models\Customer;
use App\Models\Tenant;
use App\Services\TenantQuotaService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.tenant')]
class Index extends Component
{
    use AuthorizesRequests, DispatchesToast, InteractsWithTenant, WithPagination;

    #[Url]
    public string $search = '';

    public function mount(Tenant $tenant): void
    {
        $this->mountTenant($tenant);

        $quota = app(TenantQuotaService::class);

        if ($quota->isAtOrOverCustomerLimit($this->tenant) && ! session('customer_limit_notified')) {
            session(['customer_limit_notified' => true]);
            $this->toastError($quota->limitMessage($this->tenant));
        }
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function archive(int $id): void
    {
        $customer = Customer::query()->findOrFail($id);
        $this->authorize('update', $customer);
        $customer->update(['status' => CustomerStatus::Archived]);
        $this->toast('تم أرشفة العميل.');
    }

    public function render(TenantQuotaService $quota)
    {
        $customers = Customer::query()
            ->when($this->search, fn ($q) => $q->where(function ($q) {
                $q->where('name', 'like', "%{$this->search}%")
                    ->orWhere('phone', 'like', "%{$this->search}%");
            }))
            ->latest()
            ->paginate(15);

        return view('livewire.tenant.customers.index', [
            'customers' => $customers,
            'customerLimitReached' => $quota->isAtOrOverCustomerLimit($this->tenant),
            'customerLimitMessage' => $quota->bannerMessage($this->tenant),
        ])->layoutData(['tenant' => $this->tenant, 'header' => 'العملاء']);
    }
}
