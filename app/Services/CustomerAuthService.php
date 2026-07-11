<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class CustomerAuthService
{
    public function __construct(protected UserAccountService $accounts) {}

    /**
     * @return Collection<int, User>
     */
    public function accessibleAccountsForPhone(string $phone): Collection
    {
        $phone = $this->accounts->normalizePhone($phone) ?? '';

        if ($phone === '') {
            return collect();
        }

        return User::query()
            ->where('phone', $phone)
            ->where('role', UserRole::Customer)
            ->where('is_active', true)
            ->with(['tenant.subscription', 'customerProfile'])
            ->get()
            ->filter(fn (User $user): bool => $this->tenantAllowsPortalAccess($user));
    }

    /**
     * @return Collection<int, User>
     */
    public function findMatchingAccounts(string $phone, string $password): Collection
    {
        return $this->accessibleAccountsForPhone($phone)
            ->filter(fn (User $user): bool => Hash::check($password, $user->password))
            ->values();
    }

    /**
     * @return array{user: User, tenant: \App\Models\Tenant}
     */
    public function authenticate(string $phone, string $password, ?int $tenantId = null): array
    {
        $matches = $this->findMatchingAccounts($phone, $password);

        if ($tenantId !== null) {
            $matches = $matches->where('tenant_id', $tenantId)->values();
        }

        if ($matches->isEmpty()) {
            throw ValidationException::withMessages([
                'phone' => 'رقم الهاتف أو كلمة المرور غير صحيحة.',
            ]);
        }

        if ($matches->count() > 1) {
            throw ValidationException::withMessages([
                'phone' => 'يوجد أكثر من سوق مرتبط بهذا الرقم. استخدم صفحة اختيار السوق.',
            ]);
        }

        /** @var User $user */
        $user = $matches->first();

        return ['user' => $user, 'tenant' => $user->tenant];
    }

    public function tenantAllowsPortalAccess(User $user): bool
    {
        $tenant = $user->tenant;

        if (! $tenant?->isActive()) {
            return false;
        }

        $subscription = $tenant->subscription;

        if ($subscription && ! $subscription->isValid()) {
            return false;
        }

        return $user->customerProfile !== null;
    }
}
