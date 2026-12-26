<?php

namespace App\Enums;

enum PaymentKind: string
{
    case Legacy = 'legacy';
    case DownPayment = 'down_payment';
    case Installment = 'installment';

    public function label(): string
    {
        return match ($this) {
            self::Legacy => 'رصيد سابق',
            self::DownPayment => 'مقدمة',
            self::Installment => 'قسط',
        };
    }
}
