<?php

namespace App\Livewire\Tenant\Auth;

use App\Livewire\Tenant\Concerns\InteractsWithTenant;
use App\Models\Tenant;
use App\Services\MarketOwnerAuthService;
use App\Support\TenantManager;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.tenant-guest')]
class Login extends Component
{
    use InteractsWithTenant;

    public string $phone = '';

    public string $password = '';

    public bool $remember = false;

    public function mount(Tenant $tenant): void
    {
        $this->mountTenant($tenant);

        if (Auth::check() && Auth::user()->tenant_id === $tenant->id && Auth::user()->isMarketOwner()) {
            $this->redirect($this->tenantRoute('tenant.dashboard'), navigate: true);
        }
    }

    public function login(MarketOwnerAuthService $auth): void
    {
        $this->validate([
            'phone' => ['required', 'string'],
            'password' => ['required'],
        ]);

        $key = 'tenant-login:'.$this->phone.':'.$this->tenant->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['phone' => 'محاولات كثيرة. حاول لاحقاً.']);
        }

        try {
            $result = $auth->authenticate($this->phone, $this->password, $this->tenant->id);
        } catch (ValidationException $e) {
            RateLimiter::hit($key, 60);
            throw $e;
        }

        RateLimiter::clear($key);

        Auth::login($result['user'], $this->remember);
        app(TenantManager::class)->set($result['tenant']);

        $this->redirect($this->tenantRoute('tenant.dashboard'), navigate: true);
    }

    public function render()
    {
        return view('livewire.tenant.auth.login')
            ->layoutData(['tenant' => $this->tenant]);
    }
}
