<?php

namespace App\Livewire\Tenant;

use App\Livewire\Concerns\DispatchesToast;
use App\Livewire\Tenant\Concerns\InteractsWithTenant;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\UserAccountService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('layouts.tenant')]
class Settings extends Component
{
    use DispatchesToast, InteractsWithTenant, WithFileUploads;

    public string $name = '';

    public string $owner_name = '';

    public string $email = '';

    public string $address = '';

    /** @var TemporaryUploadedFile|null */
    public $logo = null;

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(Tenant $tenant): void
    {
        $this->mountTenant($tenant);

        $this->name = $tenant->name;
        $this->owner_name = $tenant->owner_name ?: $this->owner()->name;
        $this->email = (string) $tenant->email;
        $this->address = (string) $tenant->address;
    }

    public function updatedLogo(): void
    {
        $this->validateLogo();
    }

    public function save(AuditLogService $audit): void
    {
        $owner = $this->owner();
        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'owner_name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
        ], [], [
            'name' => 'اسم السوق',
            'owner_name' => 'اسم المالك',
            'email' => 'البريد الإلكتروني',
            'address' => 'العنوان',
        ]);
        $this->validateLogo();

        $data['email'] = $data['email'] ?: null;
        $data['address'] = $data['address'] ?: null;
        $oldLogo = $this->tenant->logo;

        if ($this->logo) {
            $data['logo'] = $this->logo->store('tenants/logos', 'public');
        }

        DB::transaction(function () use ($owner, $data, $audit): void {
            $this->tenant->update($data);
            $owner->update(['name' => $data['owner_name']]);
            $audit->log('tenant.settings.updated', $this->tenant);
        });

        if ($this->logo && $oldLogo) {
            Storage::disk('public')->delete($oldLogo);
        }

        $this->reloadWith('تم حفظ بيانات السوق.');
    }

    public function removeLogo(AuditLogService $audit): void
    {
        $this->owner();
        $oldLogo = $this->tenant->logo;

        $this->tenant->update(['logo' => null]);
        $audit->log('tenant.settings.updated', $this->tenant);

        if ($oldLogo) {
            Storage::disk('public')->delete($oldLogo);
        }

        $this->reloadWith('تم حذف الشعار.');
    }

    public function changePassword(UserAccountService $accounts): void
    {
        $owner = $this->owner();
        $this->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [], [
            'current_password' => 'كلمة المرور الحالية',
            'password' => 'كلمة المرور الجديدة',
        ]);

        $key = 'owner-password:'.$owner->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['current_password' => 'محاولات كثيرة. حاول لاحقاً.']);
        }

        if (! Hash::check($this->current_password, $owner->password)) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['current_password' => 'كلمة المرور الحالية غير صحيحة.']);
        }

        RateLimiter::clear($key);
        $accounts->changePassword($owner, $this->password);

        $this->reset(['current_password', 'password', 'password_confirmation']);
        $this->toast('تم تغيير كلمة المرور بنجاح.');
    }

    public function render()
    {
        return view('livewire.tenant.settings', ['loginPhone' => $this->owner()->phone])
            ->layoutData(['tenant' => $this->tenant, 'header' => 'الإعدادات']);
    }

    /** The signed-in owner of this market, and nobody else. */
    private function owner(): User
    {
        $user = auth()->user();
        abort_unless($user?->isMarketOwner() && $user->tenant_id === $this->tenant->id, 403);

        return $user;
    }

    /** No SVG: it can carry scripts and the file is served from this site. */
    private function validateLogo(): void
    {
        try {
            $this->validate(
                ['logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']],
                [
                    'logo.image' => 'الشعار يجب أن يكون صورة JPG أو PNG أو WEBP.',
                    'logo.mimes' => 'الشعار يجب أن يكون صورة JPG أو PNG أو WEBP.',
                    'logo.max' => 'حجم الشعار يجب ألا يتجاوز 2 ميغابايت.',
                ],
            );
        } catch (ValidationException $exception) {
            $this->logo = null;
            throw $exception;
        }
    }

    /** A full reload, so the name and logo in the menu change too. */
    private function reloadWith(string $message): void
    {
        $this->toastRedirect($message);
        $this->redirect($this->tenantRoute('tenant.settings'));
    }
}
