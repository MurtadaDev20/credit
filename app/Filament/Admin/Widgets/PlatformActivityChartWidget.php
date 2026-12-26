<?php

namespace App\Filament\Admin\Widgets;

use App\Services\PlatformStatsService;
use Filament\Widgets\ChartWidget;

class PlatformActivityChartWidget extends ChartWidget
{
    protected static ?string $heading = 'العقود والتحصيلات (آخر 6 أشهر)';

    protected static ?string $description = 'مقارنة شهرية بين مبالغ العقود الجديدة والتحصيلات';

    protected static ?int $sort = 2;

    protected static bool $isLazy = true;

    protected int | string | array $columnSpan = 'full';

    protected static ?string $maxHeight = '280px';

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $data = app(PlatformStatsService::class)->monthlyActivity(6);

        return [
            'datasets' => [
                [
                    'label' => 'العقود الجديدة (د.ع)',
                    'data' => $data['contracts'],
                    'backgroundColor' => 'rgba(47, 87, 138, 0.75)',
                    'borderColor' => '#2F578A',
                    'borderWidth' => 1,
                    'borderRadius' => 6,
                ],
                [
                    'label' => 'التحصيلات (د.ع)',
                    'data' => $data['collections'],
                    'backgroundColor' => 'rgba(54, 173, 163, 0.75)',
                    'borderColor' => '#36ADA3',
                    'borderWidth' => 1,
                    'borderRadius' => 6,
                ],
            ],
            'labels' => $data['labels'],
        ];
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => [
                    'position' => 'bottom',
                    'rtl' => true,
                ],
            ],
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'ticks' => [
                        'callback' => null,
                    ],
                ],
            ],
        ];
    }
}
