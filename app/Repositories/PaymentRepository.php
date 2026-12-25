<?php

namespace App\Repositories;

use App\Models\Payment;
use App\Support\SequenceNumber;

class PaymentRepository
{
    public function nextNumber(int $tenantId): string
    {
        return SequenceNumber::next(Payment::class, 'payment_number', 'PAY-', $tenantId);
    }
}
