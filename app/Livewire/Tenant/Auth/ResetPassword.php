<?php

namespace App\Livewire\Tenant\Auth;

use App\Livewire\Concerns\DispatchesToast;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.tenant-guest')]
class ResetPassword extends Component
{
    use DispatchesToast;
    public string $token = '';

    public string $phone = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(string $token): void
    {
        $this->token = $token;
        $this->phone = request('phone', '');
    }

    public function resetPassword(): void
    {
        $this->validate([
            'phone' => ['required', 'string'],
            'password' => ['required', 'min:8', 'confirmed'],
        ]);
        $this->toast('تم تحديث كلمة المرور.');
    }

    public function render()
    {
        return view('livewire.tenant.auth.reset-password');
    }
}
