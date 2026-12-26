<?php

namespace App\Livewire\Tenant\Auth;

use App\Livewire\Tenant\Concerns\InteractsWithTenant;
use App\Models\Tenant;
use App\Services\SettingService;
use App\Support\WhatsApp;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** The system sends no reset messages, so this page says who can give a new password. */
#[Layout('layouts.tenant-guest')]
class ForgotPassword extends Component
{
    use InteractsWithTenant;

    public function mount(Tenant $tenant): void
    {
        $this->mountTenant($tenant);
    }

    public function render(SettingService $settings)
    {
        $phone = $settings->subscriptionContactPhone();

        return view('livewire.tenant.auth.forgot-password', [
            'phone' => $phone,
            'whatsApp' => WhatsApp::link($phone, 'مرحباً، أنا مالك سوق «'.$this->tenant->name.'» ونسيت كلمة المرور. أرجو إعطائي كلمة جديدة.'),
        ])->layoutData(['tenant' => $this->tenant]);
    }
}
