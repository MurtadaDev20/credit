<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;
use App\Services\TenantQuotaService;

class CustomerPolicy
{
    public function viewAny(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->isMarketOwner() && $user->tenant_id !== null;
    }

    public function view(User $user, Customer $customer): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->isMarketOwner() && $user->tenant_id === $customer->tenant_id;
    }

    public function create(User $user): bool
    {
        if (! $user->isMarketOwner() || $user->tenant_id === null) {
            return false;
        }

        return app(TenantQuotaService::class)->canAddCustomer($user->tenant);
    }

    public function update(User $user, Customer $customer): bool
    {
        return $user->isMarketOwner() && $user->tenant_id === $customer->tenant_id;
    }

    public function delete(User $user, Customer $customer): bool
    {
        return $user->isMarketOwner() && $user->tenant_id === $customer->tenant_id;
    }

    public function viewOwn(User $user, Customer $customer): bool
    {
        return $user->isCustomer() && $user->customer_id === $customer->id;
    }
}
