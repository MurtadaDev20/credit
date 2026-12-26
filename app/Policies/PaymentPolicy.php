<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function create(User $user): bool
    {
        return $user->isMarketStaff();
    }

    public function cancel(User $user, Payment $payment): bool
    {
        return $user->isMarketOwner() && $user->tenant_id === $payment->tenant_id;
    }

    public function view(User $user, Payment $payment): bool
    {
        if ($user->isMarketStaff()) {
            return $user->tenant_id === $payment->tenant_id;
        }

        return $user->isCustomer() && $user->customer_id === $payment->customer_id;
    }
}
