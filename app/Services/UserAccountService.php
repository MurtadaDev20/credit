<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\PasswordHistory;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class UserAccountService
{
    public function __construct(protected AuditLogService $audit) {}

    /** Too many combinations to guess, without the letters and digits that are easily confused (l, o, 0, 1). */
    public static function temporaryPassword(): string
    {
        $characters = 'abcdefghijkmnpqrstuvwxyz23456789';

        return implode('', array_map(fn () => $characters[random_int(0, strlen($characters) - 1)], range(1, 8)));
    }

    public function createMarketOwner(Tenant $tenant, array $data, string $plainPassword, bool $mustChange = true): User
    {
        $phone = $this->normalizePhone($data['phone'] ?? $tenant->phone);

        return User::query()->create([
            'tenant_id' => $tenant->id,
            'role' => UserRole::MarketOwner,
            'name' => $data['name'],
            'email' => $data['email'] ?? ($phone.'@owner.local'),
            'phone' => $phone,
            'password' => $plainPassword,
            'is_super_admin' => false,
            'is_active' => true,
            'must_change_password' => $mustChange,
        ]);
    }

    public function createCustomerUser(Customer $customer, string $plainPassword, bool $mustChange = true): User
    {
        return DB::transaction(function () use ($customer, $plainPassword, $mustChange) {
            $phone = $this->normalizePhone($customer->phone) ?? 'customer';

            $exists = User::query()
                ->where('tenant_id', $customer->tenant_id)
                ->where('phone', $phone)
                ->where('role', UserRole::Customer)
                ->exists();

            if ($exists) {
                throw ValidationException::withMessages([
                    'phone' => 'رقم الهاتف مستخدم بالفعل في هذا السوق.',
                ]);
            }

            $user = User::query()->create([
                'tenant_id' => $customer->tenant_id,
                'customer_id' => $customer->id,
                'role' => UserRole::Customer,
                'name' => $customer->name,
                'phone' => $this->normalizePhone($customer->phone),
                'email' => $phone.'+'.$customer->id.'@customer.local',
                'password' => $plainPassword,
                'is_super_admin' => false,
                'is_active' => true,
                'must_change_password' => $mustChange,
            ]);

            $this->audit->log('customer.user.created', $user);

            return $user;
        });
    }

    public function changePassword(User $user, string $newPassword, bool $clearMustChange = true): void
    {
        if (Hash::check($newPassword, $user->password)) {
            throw ValidationException::withMessages([
                'password' => 'لا يمكن استخدام كلمة المرور الحالية.',
            ]);
        }

        PasswordHistory::query()->create([
            'user_id' => $user->id,
            'password' => $user->password,
        ]);

        $user->update([
            'password' => $newPassword,
            'must_change_password' => ! $clearMustChange,
            'password_changed_at' => now(),
        ]);

        $this->audit->log('user.password.changed', $user);
    }

    /**
     * For a customer who forgot the password. Only this market's account changes: the market knows the new
     * password, so it must not open the customer's other markets.
     */
    public function resetCustomerPassword(User $user): string
    {
        return $this->giveTemporaryPassword($user, 'customer.password.reset');
    }

    /** The email is only a placeholder for the column; employees log in with the phone. */
    public function createEmployee(Tenant $tenant, string $name, string $phone): string
    {
        $password = self::temporaryPassword();
        $phone = $this->normalizePhone($phone);

        DB::transaction(function () use ($tenant, $name, $phone, $password): void {
            $this->ensureStaffPlace($tenant);

            if (User::query()->where('tenant_id', $tenant->id)->where('phone', $phone)->exists()) {
                throw ValidationException::withMessages(['phone' => 'رقم الهاتف مستخدم بالفعل في هذا السوق.']);
            }

            $user = User::query()->create([
                'tenant_id' => $tenant->id,
                'role' => UserRole::Employee,
                'name' => $name,
                'phone' => $phone,
                'email' => $phone.'@staff.local',
                'password' => $password,
                'is_super_admin' => false,
                'is_active' => true,
                'must_change_password' => true,
            ]);

            $this->audit->log('employee.created', $user);
        });

        return $password;
    }

    public function resetEmployeePassword(User $user): string
    {
        return $this->giveTemporaryPassword($user, 'employee.password.reset');
    }

    public function setEmployeeActive(User $user, bool $active): void
    {
        DB::transaction(function () use ($user, $active): void {
            if ($active && ! $user->is_active) {
                $this->ensureStaffPlace($user->tenant);
            }

            $user->update(['is_active' => $active]);
            $this->audit->log($active ? 'employee.activated' : 'employee.stopped', $user);
        });
    }

    /** Locks the market first, so two requests together cannot pass the plan's limit. */
    private function ensureStaffPlace(Tenant $tenant): void
    {
        Tenant::query()->whereKey($tenant->id)->lockForUpdate()->first();
        $max = $tenant->maxStaff();

        if ($max !== null && $tenant->staffCount() >= $max) {
            throw ValidationException::withMessages([
                'limit' => "وصلت إلى حد المستخدمين في خطتك ({$max} مع المالك). أوقف موظفاً أو تواصل مع إدارة المنصة.",
            ]);
        }
    }

    private function giveTemporaryPassword(User $user, string $action): string
    {
        $password = self::temporaryPassword();

        DB::transaction(function () use ($user, $password, $action): void {
            PasswordHistory::query()->create([
                'user_id' => $user->id,
                'password' => $user->password,
            ]);

            $user->update([
                'password' => $password,
                'must_change_password' => true,
                'password_changed_at' => now(),
            ]);

            $this->audit->log($action, $user);
        });

        return $password;
    }

    /** Gives another account of the same customer the password the customer already chose. */
    public function copyPassword(User $from, User $to): void
    {
        PasswordHistory::query()->create([
            'user_id' => $to->id,
            'password' => $to->password,
        ]);

        $to->update([
            'password' => $from->password,
            'must_change_password' => false,
            'password_changed_at' => now(),
        ]);

        $this->audit->log('user.password.changed', $to);
    }

    public function adminUpdateMarketOwner(User $user, array $data): User
    {
        $phone = $this->normalizePhone($data['phone'] ?? $user->phone);

        $updates = [
            'name' => $data['name'] ?? $user->name,
            'phone' => $phone,
            'email' => $phone ? $phone.'@owner.local' : $user->email,
            'is_active' => $data['is_active'] ?? $user->is_active,
            'must_change_password' => $data['must_change_password'] ?? $user->must_change_password,
        ];

        if (filled($data['password'] ?? null)) {
            PasswordHistory::query()->create([
                'user_id' => $user->id,
                'password' => $user->password,
            ]);

            $updates['password'] = $data['password'];
            $updates['password_changed_at'] = now();
        }

        $user->update($updates);
        $this->audit->log('market_owner.updated_by_admin', $user);

        return $user->fresh();
    }

    public function normalizePhone(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        return preg_replace('/\s+/', '', trim($phone)) ?: null;
    }
}
