<?php

namespace App\Livewire\Shared;

use App\Livewire\Concerns\DispatchesToast;
use App\Livewire\Tenant\Concerns\InteractsWithTenant;
use App\Models\Tenant;
use App\Services\UserAccountService;
use Livewire\Component;

class ChangePassword extends Component
{
    use DispatchesToast, InteractsWithTenant;

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(Tenant $tenant): void
    {
        $this->mountTenant($tenant);
    }

    public function save(UserAccountService $service): void
    {
        $this->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $service->changePassword(auth()->user(), $this->password);

        $this->toastRedirect('تم تغيير كلمة المرور بنجاح.');

        $route = auth()->user()->isCustomer() ? 'portal.dashboard' : 'tenant.dashboard';
        $this->redirect(route($route, ['tenant' => $this->tenant->slug]));
    }

    public function render()
    {
        $layout = auth()->user()?->isCustomer() ? 'layouts.portal' : 'layouts.tenant';

        return view('livewire.shared.change-password')
            ->layout($layout, [
                'tenant' => $this->tenant,
                'header' => 'تغيير كلمة المرور',
            ]);
    }
}
