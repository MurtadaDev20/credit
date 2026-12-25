<?php

namespace App\Enums;

/** Always derived from the dates and amounts, never stored. */
enum InstallmentStatus: string
{
    case Paid = 'paid';
    case Overdue = 'overdue';
    case DueToday = 'due_today';
    case Partial = 'partial';
    case Upcoming = 'upcoming';

    public function label(): string
    {
        return match ($this) {
            self::Paid => 'مسدد',
            self::Overdue => 'متأخر',
            self::DueToday => 'مستحق اليوم',
            self::Partial => 'مسدد جزئياً',
            self::Upcoming => 'قادم',
        };
    }
}
