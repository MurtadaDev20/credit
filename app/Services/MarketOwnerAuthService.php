<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class MarketOwnerAuthService
{
    public const EMPLOYEE_STOPPED = 'حسابك موقوف. راجع صاحب السوق.';

    public function __construct(protected UserAccountService $accounts) {}

    /**
     * @return array{user: User, tenant: Tenant}
     */
    public function authenticate(string $phone, string $password, ?int $tenantId = null): array
    {
        $phone = $this->accounts->normalizePhone($phone) ?? '';

        $query = User::query()
            ->where('phone', $phone)
            ->whereIn('role', [UserRole::MarketOwner, UserRole::Employee])
            ->with('tenant');

        if ($tenantId !== null) {
            $query->where('tenant_id', $tenantId);
        }

        $candidates = $query->get()->filter(
            fn (User $user) => Hash::check($password, $user->password)
        );

        if ($candidates->isEmpty()) {
            throw ValidationException::withMessages([
                'phone' => 'رقم الهاتف أو كلمة المرور غير صحيحة.',
            ]);
        }

        // Said only after the right password, so a phone number alone does not reveal that an account exists.
        $stoppedEmployee = $candidates->every(fn (User $user) => $user->isEmployee());
        $candidates = $candidates->where('is_active', true);

        if ($candidates->isEmpty()) {
            throw ValidationException::withMessages([
                'phone' => $stoppedEmployee ? self::EMPLOYEE_STOPPED : app(SettingService::class)->accountInactiveMessage(),
            ]);
        }

        if ($candidates->count() > 1) {
            throw ValidationException::withMessages([
                'phone' => 'يوجد أكثر من سوق مرتبط بهذا الرقم. تواصل مع الدعم.',
            ]);
        }

        /** @var User $user */
        $user = $candidates->first();

        if (! $user->tenant) {
            throw ValidationException::withMessages([
                'phone' => 'حساب السوق غير مكتمل. تواصل مع الدعم.',
            ]);
        }

        if (! $user->tenant->isActive()) {
            throw ValidationException::withMessages([
                'phone' => app(SettingService::class)->tenantSuspendedMessage(),
            ]);
        }

        $subscription = $user->tenant->subscription;
        if ($subscription && ! $subscription->isValid()) {
            throw ValidationException::withMessages([
                'phone' => app(SettingService::class)->subscriptionExpiredMessage(),
            ]);
        }

        return ['user' => $user, 'tenant' => $user->tenant];
    }
}
