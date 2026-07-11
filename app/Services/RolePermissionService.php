<?php

namespace App\Services;

use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionService
{
    public const PERMISSIONS = [
        'customers' => ['view', 'create', 'update', 'delete', 'archive'],
        'products' => ['view', 'create', 'update', 'delete'],
        'invoices' => ['view', 'create', 'update', 'cancel', 'print'],
        'payments' => ['view', 'create', 'update', 'cancel'],
        'reports' => ['view', 'export'],
        'users' => ['view', 'create', 'update', 'delete'],
        'roles' => ['view', 'create', 'update', 'delete'],
        'settings' => ['view', 'update'],
    ];

    public const DEFAULT_ROLES = [
        'مدير النظام' => '*',
        'مالك السوق' => '*',
        'مدير فرع' => ['customers', 'products', 'invoices', 'payments', 'reports'],
        'محاسب' => ['customers', 'invoices', 'payments', 'reports'],
        'كاشير' => ['customers.view', 'invoices.view', 'invoices.create', 'payments.view', 'payments.create'],
        'موظف مبيعات' => ['customers', 'products', 'invoices'],
        'مراقب' => ['customers.view', 'products.view', 'invoices.view', 'payments.view', 'reports.view'],
    ];

    public function seedGlobalPermissions(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $group => $actions) {
            foreach ($actions as $action) {
                Permission::findOrCreate("{$group}.{$action}", 'web');
            }
        }
    }

    public function seedTenantRoles(int $tenantId): void
    {
        setPermissionsTeamId($tenantId);

        foreach (self::DEFAULT_ROLES as $roleName => $permissions) {
            $role = Role::findOrCreate($roleName, 'web');

            if ($permissions === '*') {
                $role->syncPermissions(Permission::all());

                continue;
            }

            $permissionNames = [];
            foreach ($permissions as $permission) {
                if (str_contains($permission, '.')) {
                    $permissionNames[] = $permission;
                } else {
                    foreach (self::PERMISSIONS[$permission] ?? [] as $action) {
                        $permissionNames[] = "{$permission}.{$action}";
                    }
                }
            }

            $role->syncPermissions($permissionNames);
        }
    }
}
