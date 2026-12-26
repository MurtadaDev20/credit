<?php

namespace App\Enums;

/** Where a market stands with its subscription to the platform. */
enum MarketBillingState: string
{
    case Expired = 'expired';
    case Unpaid = 'unpaid';
    case Trial = 'trial';
    case Paid = 'paid';
    case Cancelled = 'cancelled';
    case None = 'none';

    public function label(): string
    {
        return match ($this) {
            self::Expired => 'منتهي',
            self::Unpaid => 'لم يدفع',
            self::Trial => 'تجريبي',
            self::Paid => 'دافع',
            self::Cancelled => 'ملغي',
            self::None => 'بدون اشتراك',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Expired => 'danger',
            self::Unpaid => 'warning',
            self::Trial => 'info',
            self::Paid => 'success',
            self::Cancelled, self::None => 'gray',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return array_column(array_map(fn (self $state): array => [$state->value, $state->label()], self::cases()), 1, 0);
    }
}
