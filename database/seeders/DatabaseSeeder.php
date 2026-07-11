<?php

namespace Database\Seeders;

use App\Enums\CustomerStatus;
use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Services\RolePermissionService;
use App\Services\SettingService;
use App\Services\TenantService;
use App\Services\UserAccountService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        app(SettingService::class)->seedDefaults();
        app(RolePermissionService::class)->seedGlobalPermissions();

        User::query()->updateOrCreate(
            ['email' => 'admin@platform.test'],
            [
                'name' => 'مدير المنصة',
                'role' => UserRole::SuperAdmin,
                'password' => Hash::make('password'),
                'is_super_admin' => true,
                'is_active' => true,
            ]
        );

        $basic = Plan::query()->firstOrCreate(
            ['slug' => 'basic'],
            [
                'name' => 'أساسي',
                'description' => 'خطة أساسية',
                'price_monthly' => 50000,
                'price_yearly' => 500000,
                'max_users' => 3,
                'max_customers' => 100,
                'max_invoices' => 500,
                'trial_days' => 14,
                'features' => ['customers', 'debts', 'payments'],
                'is_active' => true,
            ]
        );

        $tenant = Tenant::query()->where('slug', 'nakhil-market')->first();

        if (! $tenant) {
            $tenant = app(TenantService::class)->create(
                [
                    'name' => 'سوق النخيل',
                    'owner_name' => 'أبو أحمد',
                    'slug' => 'nakhil-market',
                    'email' => 'info@nakhil.test',
                    'phone' => '07700000001',
                    'notification_days_before_expiry' => 7,
                ],
                $basic,
                [
                    'name' => 'مالك السوق',
                    'phone' => '07700000001',
                    'password' => 'password',
                    'must_change_password' => false,
                ]
            );
        } else {
            User::query()
                ->where('tenant_id', $tenant->id)
                ->where('role', UserRole::MarketOwner)
                ->update([
                    'role' => UserRole::MarketOwner,
                    'phone' => $tenant->phone ?? '07700000001',
                ]);
        }

        app(RolePermissionService::class)->seedTenantRoles($tenant->id);
        setPermissionsTeamId($tenant->id);
        $owner = User::query()->where('tenant_id', $tenant->id)->where('role', UserRole::MarketOwner)->first();
        $owner?->assignRole('مالك السوق');

        $customer = Customer::query()->firstOrCreate(
            ['tenant_id' => $tenant->id, 'phone' => '07712345678'],
            [
                'name' => 'أبو أحمد',
                'status' => CustomerStatus::Active,
                'credit_limit' => 0,
                'balance' => 0,
            ]
        );

        if (! User::query()->where('customer_id', $customer->id)->exists()) {
            app(UserAccountService::class)->createCustomerUser($customer, 'customer123', mustChange: false);
        }
    }
}
