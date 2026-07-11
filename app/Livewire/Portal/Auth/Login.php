<?php

namespace App\Livewire\Portal\Auth;

use App\Enums\UserRole;
use App\Livewire\Tenant\Concerns\InteractsWithTenant;
use App\Models\Tenant;
use App\Models\User;
use App\Services\UserAccountService;
use App\Support\TenantManager;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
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
    }

    public function login(UserAccountService $accounts): void
    {
        $this->validate([
            'phone' => ['required', 'string'],
            'password' => ['required'],
        ]);

        $phone = $accounts->normalizePhone($this->phone) ?? '';

        $key = 'portal-login:'.$phone;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['phone' => 'محاولات كثيرة. حاول لاحقاً.']);
        }

        $user = User::query()
            ->where('phone', $phone)
            ->where('tenant_id', $this->tenant->id)
            ->where('role', UserRole::Customer)
            ->where('is_active', true)
            ->first();

        if (! $user || ! Hash::check($this->password, $user->password)) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['phone' => 'بيانات الدخول غير صحيحة.']);
        }

        RateLimiter::clear($key);
        Auth::login($user, $this->remember);
        app(TenantManager::class)->set($this->tenant);

        $this->redirect(route('portal.dashboard', $this->tenant));
    }

    public function render()
    {
        return view('livewire.portal.auth.login')->layoutData(['tenant' => $this->tenant]);
    }
}
