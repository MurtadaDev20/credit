<?php

namespace App\Enums;

enum InstallmentFrequency: string
{
    case Monthly = 'monthly';
    case Weekly = 'weekly';

    public function label(): string
    {
        return match ($this) {
            self::Monthly => 'شهري',
            self::Weekly => 'أسبوعي',
        };
    }
}
