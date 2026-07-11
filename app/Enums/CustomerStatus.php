<?php

namespace App\Enums;

enum CustomerStatus: string
{
    case Active = 'active';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'نشط',
            self::Archived => 'مؤرشف',
        };
    }
}
