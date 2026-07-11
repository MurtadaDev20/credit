<?php

namespace App\Enums;

enum InvoiceType: string
{
    case Cash = 'cash';
    case Credit = 'credit';
    case Mixed = 'mixed';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'نقدية',
            self::Credit => 'آجلة',
            self::Mixed => 'مختلطة',
        };
    }
}
