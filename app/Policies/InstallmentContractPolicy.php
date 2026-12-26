<?php

namespace App\Policies;

use App\Models\InstallmentContract;
use App\Models\User;

class InstallmentContractPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || ($user->isMarketStaff() && $user->tenant_id !== null);
    }

    public function view(User $user, InstallmentContract $contract): bool
    {
        return $user->isSuperAdmin() || ($user->isMarketStaff() && $user->tenant_id === $contract->tenant_id);
    }

    /** Totals and collections of the whole market. */
    public function viewReports(User $user): bool
    {
        return $user->isSuperAdmin() || ($user->isMarketOwner() && $user->tenant_id !== null);
    }

    public function create(User $user): bool
    {
        return $user->isMarketStaff() && $user->tenant_id !== null;
    }

    /** Notes and guarantor only; amounts never change after saving. */
    public function update(User $user, InstallmentContract $contract): bool
    {
        return $this->owns($user, $contract);
    }

    public function cancel(User $user, InstallmentContract $contract): bool
    {
        return $this->owns($user, $contract);
    }

    public function viewOwn(User $user, InstallmentContract $contract): bool
    {
        return $user->isCustomer() && $user->customer_id === $contract->customer_id;
    }

    private function owns(User $user, InstallmentContract $contract): bool
    {
        return $user->isMarketOwner() && $user->tenant_id === $contract->tenant_id;
    }
}
