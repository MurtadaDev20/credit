<?php

namespace App\Livewire\Tenant\Auth;

use App\Services\MarketOwnerAuthService;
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

    public function mount(): void
    {
        $user = Auth::user();

        if ($user && $user->isMarketOwner() && $user->tenant) {
            $this->redirect(route('tenant.dashboard', ['tenant' => $user->tenant->slug]), navigate: true);
        }
    }

    public function login(MarketOwnerAuthService $auth): void
    {
        $this->validate([
            'phone' => ['required', 'string'],
            'password' => ['required'],
        ]);

        $key = 'market-login:'.$this->phone;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['phone' => 'محاولات كثيرة. حاول لاحقاً.']);
        }

        try {
            $result = $auth->authenticate($this->phone, $this->password);
        } catch (ValidationException $e) {
            RateLimiter::hit($key, 60);
            throw $e;
        }

        RateLimiter::clear($key);

        Auth::login($result['user'], $this->remember);
        app(TenantManager::class)->set($result['tenant']);

        $this->redirect(route('tenant.dashboard', ['tenant' => $result['tenant']->slug]), navigate: true);
    }

    public function render()
    {
        return view('livewire.tenant.auth.global-login')
            ->layoutData(['title' => 'دخول مالك السوق']);
    }
}
