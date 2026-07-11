<?php

namespace App\Filament\Tenant\Widgets;

use App\Services\DashboardService;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $stats = app(DashboardService::class)->stats();

        return [
            Stat::make('إجمالي الديون', number_format($stats['total_debts'], 2).' ر.س')
                ->description('رصيد جميع العملاء')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('danger'),
            Stat::make('عدد العملاء', $stats['total_customers'])
                ->description('إجمالي العملاء المسجلين')
                ->descriptionIcon('heroicon-m-users')
                ->color('primary'),
            Stat::make('مبيعات نقدية', number_format($stats['cash_sales'], 2).' ر.س')
                ->description('المبالغ المحصلة نقداً')
                ->descriptionIcon('heroicon-m-currency-dollar')
                ->color('success'),
            Stat::make('مبيعات آجلة', number_format($stats['credit_sales'], 2).' ر.س')
                ->description('المبالغ المتبقية على الآجل')
                ->descriptionIcon('heroicon-m-document-text')
                ->color('warning'),
            Stat::make('تحصيل اليوم', number_format($stats['daily_payments'], 2).' ر.س')
                ->description('مدفوعات اليوم')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success'),
            Stat::make('ديون متأخرة', number_format($stats['overdue_debts'], 2).' ر.س')
                ->description('فواتير تجاوزت تاريخ الاستحقاق')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color('danger'),
        ];
    }
}
