<?php

namespace App\Policies;

use App\Models\DebtTransaction;
use App\Models\User;

class DebtTransactionPolicy
{
    public function create(User $user): bool
    {
        return $user->isMarketOwner();
    }

    public function update(User $user, DebtTransaction $transaction): bool
    {
        return $user->isMarketOwner() && $user->tenant_id === $transaction->tenant_id;
    }

    public function delete(User $user, DebtTransaction $transaction): bool
    {
        return $user->isMarketOwner() && $user->tenant_id === $transaction->tenant_id;
    }
}
