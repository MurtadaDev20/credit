<?php

namespace App\Enums;

enum UserRole: string
{
    case SuperAdmin = 'super_admin';
    case MarketOwner = 'market_owner';
    case Employee = 'employee';
    case Customer = 'customer';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'مدير المنصة',
            self::MarketOwner => 'مالك السوق',
            self::Employee => 'موظف',
            self::Customer => 'عميل',
        };
    }
}
