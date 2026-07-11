<?php

namespace App\Filament\Admin\Widgets;

use App\Services\PlatformStatsService;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PlatformStatsWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = true;

    protected int | string | array $columnSpan = 'full';

    protected function getHeading(): ?string
    {
        return 'نظرة عامة على المنصة';
    }

    protected function getStats(): array
    {
        $stats = app(PlatformStatsService::class)->stats();

        return [
            Stat::make('إجمالي الأسواق', number_format($stats['total_markets']))
                ->description('نشط: '.$stats['active_markets'].' | موقوف: '.$stats['suspended_markets'])
                ->descriptionIcon('heroicon-m-building-storefront')
                ->color('primary'),

            Stat::make('اشتراكات منتهية', number_format($stats['expired_markets']))
                ->description('تنتهي خلال 7 أيام: '.$stats['expiring_soon'])
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color('danger'),

            Stat::make('اشتراكات تجريبية', number_format($stats['trial_subscriptions']))
                ->description('نشطة مدفوعة: '.$stats['active_subscriptions'])
                ->descriptionIcon('heroicon-m-clock')
                ->color('warning'),

            Stat::make('إجمالي العملاء', number_format($stats['total_customers']))
                ->description('مدينون: '.$stats['customers_with_debt'].' | جدد هذا الشهر: '.$stats['new_customers_month'])
                ->descriptionIcon('heroicon-m-users')
                ->color('info'),

            Stat::make('إجمالي الديون', number_format($stats['total_debt']).' د.ع')
                ->description('متوسط الدين: '.number_format($stats['avg_debt']).' د.ع')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('danger'),

            Stat::make('مشتريات اليوم', number_format($stats['purchases_today']).' د.ع')
                ->description('هذا الشهر: '.number_format($stats['purchases_month']).' د.ع')
                ->descriptionIcon('heroicon-m-shopping-cart')
                ->color('warning'),

            Stat::make('تحصيل اليوم', number_format($stats['collections_today']).' د.ع')
                ->description('هذا الشهر: '.number_format($stats['collections_month']).' د.ع')
                ->descriptionIcon('heroicon-m-currency-dollar')
                ->color('success'),

            Stat::make('أسواق جديدة', number_format($stats['new_this_month']))
                ->description('اليوم: '.$stats['new_today'].' | خطط نشطة: '.$stats['plans_count'])
                ->descriptionIcon('heroicon-m-sparkles')
                ->color('success'),
        ];
    }
}
