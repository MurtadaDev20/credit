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
