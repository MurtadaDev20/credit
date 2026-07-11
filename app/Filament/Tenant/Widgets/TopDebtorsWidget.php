<?php

namespace App\Filament\Tenant\Widgets;

use App\Services\DashboardService;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class TopDebtorsWidget extends BaseWidget
{
    protected static ?string $heading = 'أكبر المدينين';

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        $debtors = app(DashboardService::class)->topDebtors(5);

        return $table
            ->query(
                \App\Models\Customer::query()
                    ->whereIn('id', $debtors->pluck('id'))
                    ->orderByDesc('balance')
            )
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('العميل'),
                Tables\Columns\TextColumn::make('phone')
                    ->label('الهاتف'),
                Tables\Columns\TextColumn::make('balance')
                    ->label('الرصيد')
                    ->money('SAR')
                    ->color('danger'),
                Tables\Columns\TextColumn::make('credit_limit')
                    ->label('حد الائتمان')
                    ->money('SAR'),
            ])
            ->paginated(false);
    }
}
