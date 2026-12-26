<?php

namespace App\Livewire\Tenant;

use App\Livewire\Concerns\DispatchesToast;
use App\Livewire\Tenant\Concerns\InteractsWithTenant;
use App\Models\Tenant;
use App\Models\User;
use App\Services\UserAccountService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.tenant')]
class Employees extends Component
{
    use DispatchesToast, InteractsWithTenant;

    public string $name = '';

    public string $phone = '';

    /** Shown once to the owner so it can be given to the employee; it is not stored as text anywhere. */
    #[Locked]
    public string $newPassword = '';

    #[Locked]
    public string $passwordFor = '';

    #[Locked]
    public string $passwordPhone = '';

    public function mount(Tenant $tenant): void
    {
        $this->mountTenant($tenant);
        $this->authorizeOwner();
    }

    public function add(UserAccountService $accounts): void
    {
        $this->authorizeOwner();
        $this->clearPassword();
        $this->phone = $accounts->normalizePhone($this->phone) ?? '';

        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9]{7,15}$/'],
        ], [], ['name' => 'الاسم', 'phone' => 'رقم الهاتف']);

        $password = $accounts->createEmployee($this->tenant, $data['name'], $data['phone']);

        $this->showPassword($password, $data['name'], $data['phone']);
        $this->reset(['name', 'phone']);
        $this->toast('تمت إضافة الموظف.');
    }

    public function resetPassword(int $id, UserAccountService $accounts): void
    {
        $this->clearPassword();
        $employee = $this->employee($id);

        $this->showPassword($accounts->resetEmployeePassword($employee), $employee->name, $employee->phone);
    }

    public function setActive(int $id, bool $active, UserAccountService $accounts): void
    {
        $this->clearPassword();
        $accounts->setEmployeeActive($this->employee($id), $active);
        $this->toast($active ? 'تم تفعيل الموظف.' : 'تم إيقاف الموظف.');
    }

    public function render()
    {
        $this->authorizeOwner();

        return view('livewire.tenant.employees', [
            'employees' => $this->tenant->employees()->orderByDesc('is_active')->orderBy('name')->get(),
            'usage' => $this->tenant->staffUsageLabel(),
        ])->layoutData(['tenant' => $this->tenant, 'header' => 'الموظفون']);
    }

    private function employee(int $id): User
    {
        $this->authorizeOwner();

        return $this->tenant->employees()->findOrFail($id);
    }

    private function authorizeOwner(): void
    {
        $user = auth()->user();
        abort_unless($user?->isMarketOwner() && $user->tenant_id === $this->tenant->id, 403);
    }

    private function showPassword(string $password, string $name, string $phone): void
    {
        $this->newPassword = $password;
        $this->passwordFor = $name;
        $this->passwordPhone = $phone;
    }

    private function clearPassword(): void
    {
        $this->resetValidation();
        $this->reset(['newPassword', 'passwordFor', 'passwordPhone']);
    }
}
