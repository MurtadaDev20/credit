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
     * Remember which accounts the visitor proved the password for in this session.
     *
     * @param  iterable<int>  $userIds
     */
    public function rememberVerifiedAccounts(iterable $userIds): void
    {
        session(['portal_verified_user_ids' => collect($userIds)->values()->all()]);
    }

    /**
     * Accounts the user may switch to. A shared phone number is not proof of ownership:
     * any market can register any number, so only password-verified accounts qualify.
     *
     * @return Collection<int, User>
     */
    public function switchableAccounts(User $user): Collection
    {
        $verified = session('portal_verified_user_ids', []);

        if (! in_array($user->id, $verified, true)) {
            $verified = [$user->id];
        }

        return $this->accessibleAccountsForPhone((string) $user->phone)
            ->whereIn('id', $verified)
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
