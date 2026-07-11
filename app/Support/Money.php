<?php

namespace App\Support;

class Money
{
    public static function format(int|float|string $amount): string
    {
        return number_format((float) $amount, 0, '.', ',').' د.ع';
    }

    public static function currency(): string
    {
        return 'IQD';
    }
}
