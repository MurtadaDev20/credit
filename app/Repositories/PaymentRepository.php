<?php

namespace App\Repositories;

use App\Models\Payment;

class PaymentRepository
{
    public function nextNumber(int $tenantId): string
    {
        $last = Payment::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->count();

        return 'PAY-'.str_pad((string) ($last + 1), 6, '0', STR_PAD_LEFT);
    }
}
