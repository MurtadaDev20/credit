<?php

namespace App\Enums;

enum SubscriptionStatus: string
{
    case Trial = 'trial';
    case Active = 'active';
    case Expired = 'expired';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Trial => 'تجريبي',
            self::Active => 'نشط',
            self::Expired => 'منتهي',
            self::Cancelled => 'ملغي',
        };
    }
}
