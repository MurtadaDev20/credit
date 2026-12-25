<?php

namespace App\Enums;

enum MarkupType: string
{
    case None = 'none';
    case Percent = 'percent';
    case Fixed = 'fixed';

    public function label(): string
    {
        return match ($this) {
            self::None => 'بدون زيادة',
            self::Percent => 'نسبة مئوية',
            self::Fixed => 'مبلغ ثابت',
        };
    }
}
