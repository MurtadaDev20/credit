<?php

namespace App\Filament\Admin\Widgets;

use App\Services\MarketBillingService;
use App\Support\Money;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Livewire\Attributes\On;

class MarketBillingStatsWidget extends BaseWidget
{
    protected static ?int $sort = -2;

    protected int|string|array $columnSpan = 'full';

    protected function getHeading(): ?string
    {
        return 'اشتراكات الأسواق';
    }

    #[On('market-billing-updated')]
    public function refreshStats(): void
    {
        $this->cachedStats = null;
    }

    protected function getStats(): array
    {
        ['counts' => $counts, 'due' => $due, 'soon' => $soon] = app(MarketBillingService::class)->summary();

        return [
            Stat::make('منتهية', number_format($counts['expired']))
                ->description('مبلغ التجديد: '.Money::format($due['expired']))
                ->descriptionIcon('heroicon-m-x-circle')
                ->color('danger'),

            Stat::make('لم تدفع', number_format($counts['unpaid']))
                ->description('الباقي عليها: '.Money::format($due['unpaid']))
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color('warning'),

            Stat::make('دافعة', number_format($counts['paid']))
                ->description('تجريبية: '.number_format($counts['trial']))
                ->descriptionIcon('heroicon-m-check-circle')
                ->color('success'),

            Stat::make('تنتهي قريباً', number_format($soon))
                ->description('خلال '.MarketBillingService::SOON_DAYS.' أيام')
                ->descriptionIcon('heroicon-m-clock')
                ->color('info'),
        ];
    }
}
