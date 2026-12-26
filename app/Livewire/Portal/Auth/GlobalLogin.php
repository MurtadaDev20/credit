<?php

namespace App\Livewire\Portal\Auth;

use App\Services\CustomerAuthService;
use App\Support\TenantManager;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.guest')]
class GlobalLogin extends Component
{
    public string $phone = '';

    public string $password = '';

    public bool $remember = false;

    public function mount(CustomerAuthService $auth): void
    {
        $user = Auth::user();

        if (! $user?->isCustomer()) {
            return;
        }

        $accounts = $auth->switchableAccounts($user);

        if ($accounts->count() > 1) {
            $this->redirect(route('portal.markets'), navigate: true);

            return;
        }

        if ($user->tenant) {
            $this->redirect(route('portal.dashboard', ['tenant' => $user->tenant->slug]), navigate: true);
        }
    }

    public function login(CustomerAuthService $auth): void
    {
        $this->validate([
            'phone' => ['required', 'string'],
            'password' => ['required'],
        ]);

        $key = 'portal-global-login:'.$this->phone;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['phone' => 'محاولات كثيرة. حاول لاحقاً.']);
        }

        $verified = $auth->findAccountsWithPassword($this->phone, $this->password);

        if ($verified->isEmpty()) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages([
                'phone' => 'رقم الهاتف أو كلمة المرور غير صحيحة.',
            ]);
        }

        RateLimiter::clear($key);

        $matches = $verified->filter(fn ($user): bool => $auth->tenantAllowsPortalAccess($user))->values();

        if ($matches->isEmpty()) {
            throw ValidationException::withMessages(['phone' => 'السوق غير متاح حالياً. راجع صاحب السوق.']);
        }

        $auth->rememberVerifiedAccounts($verified->pluck('id'));

        if ($matches->count() === 1) {
            $user = $matches->first();
            Auth::login($user, $this->remember);
            app(TenantManager::class)->set($user->tenant);

            $this->redirect(route('portal.dashboard', ['tenant' => $user->tenant->slug]), navigate: true);

            return;
        }

        session([
            'portal_picker_user_ids' => $verified->pluck('id')->all(),
            'portal_picker_remember' => $this->remember,
        ]);

        $this->redirect(route('portal.markets'), navigate: true);
    }

    public function render()
    {
        return view('livewire.portal.auth.global-login')
            ->layoutData(['title' => 'دخول العميل']);
    }
}
