<?php

namespace App\Filament\Tenant\Widgets;

use App\Services\DashboardService;
use Filament\Widgets\ChartWidget;

class MonthlySalesChart extends ChartWidget
{
    protected static ?string $heading = 'المبيعات الشهرية';

    protected static ?int $sort = 2;

    protected static ?string $maxHeight = '300px';

    protected function getData(): array
    {
        $sales = app(DashboardService::class)->monthlySales();

        return [
            'datasets' => [
                [
                    'label' => 'المبيعات',
                    'data' => array_column($sales, 'total'),
                    'backgroundColor' => '#827148',
                    'borderColor' => '#827148',
                ],
            ],
            'labels' => array_column($sales, 'month'),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
