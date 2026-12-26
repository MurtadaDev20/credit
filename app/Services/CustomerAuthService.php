<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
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
        return $this->accountsForPhone($phone)
            ->filter(fn (User $user): bool => $this->tenantAllowsPortalAccess($user));
    }

    /**
     * Includes markets that are closed for now, so the customer can be told why one does not open.
     *
     * @return Collection<int, User>
     */
    private function accountsForPhone(string $phone): Collection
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
            ->filter(fn (User $user): bool => $user->tenant !== null && $user->customerProfile !== null);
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
     * Like findMatchingAccounts(), with the markets that are closed for now.
     *
     * @return Collection<int, User>
     */
    public function findAccountsWithPassword(string $phone, string $password): Collection
    {
        return $this->accountsForPhone($phone)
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
        return $this->verifiedAccounts($user)
            ->filter(fn (User $account): bool => $this->tenantAllowsPortalAccess($account))
            ->values();
    }

    /**
     * The switchable accounts plus the verified ones whose market is closed for now.
     *
     * @return Collection<int, User>
     */
    public function verifiedAccounts(User $user): Collection
    {
        return $this->accountsForPhone((string) $user->phone)
            ->whereIn('id', $this->verifiedIds($user))
            ->values();
    }

    /**
     * Joins the accounts that open with this password to the current one: they take its password,
     * so one login opens them all from now on.
     *
     * @return Collection<int, User> The accounts added; empty when the password opens no other market.
     */
    public function link(User $user, string $password): Collection
    {
        // The market that issued a temporary password knows it, so it must never open another market.
        if ($user->mustChangePassword()) {
            throw ValidationException::withMessages(['link_password' => 'غيّر كلمة المرور المؤقتة أولاً.']);
        }

        $verified = $this->verifiedIds($user);
        $added = $this->findAccountsWithPassword((string) $user->phone, $password)->whereNotIn('id', $verified)->values();

        DB::transaction(fn () => $added->each(fn (User $account) => $this->accounts->copyPassword($user, $account)));
        $this->rememberVerifiedAccounts([...$verified, ...$added->pluck('id')]);

        return $added;
    }

    /** Keeps linked markets together after the customer changes the password in one of them. */
    public function copyPasswordToLinkedAccounts(User $user): void
    {
        User::query()
            ->whereIn('id', $this->verifiedIds($user))
            ->whereKeyNot($user->id)
            ->where('phone', $user->phone)
            ->where('role', UserRole::Customer)
            ->get()
            ->each(fn (User $account) => $this->accounts->copyPassword($user, $account));
    }

    /** @return list<int> */
    private function verifiedIds(User $user): array
    {
        $verified = session('portal_verified_user_ids', []);

        return in_array($user->id, $verified, true) ? $verified : [$user->id];
    }

    /**
     * @return array{user: User, tenant: Tenant}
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
