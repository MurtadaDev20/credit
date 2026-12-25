<?php

namespace App\Enums;

enum LedgerEntryType: string
{
    case Invoice = 'invoice';
    case Payment = 'payment';
    case Discount = 'discount';
    case Return = 'return';
    case Adjustment = 'adjustment';
    case Contract = 'contract';
    case DownPayment = 'down_payment';

    public function label(): string
    {
        return match ($this) {
            self::Invoice => 'شراء بالأجل',
            self::Payment => 'دفعة',
            self::Discount => 'خصم',
            self::Return => 'مرتجع',
            self::Adjustment => 'تسوية',
            self::Contract => 'عقد أقساط',
            self::DownPayment => 'مقدمة',
        };
    }
}
