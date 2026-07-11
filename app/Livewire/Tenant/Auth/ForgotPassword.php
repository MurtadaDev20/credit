<?php

namespace App\Livewire\Tenant\Auth;

use App\Livewire\Concerns\DispatchesToast;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.tenant-guest')]
class ForgotPassword extends Component
{
    use DispatchesToast;
    public string $phone = '';

    public function send(): void
    {
        $this->validate(['phone' => ['required', 'string']]);
        $this->toast('إذا كان الرقم مسجلاً، ستصلك رسالة إعادة التعيين.');
    }

    public function render()
    {
        return view('livewire.tenant.auth.forgot-password');
    }
}
