<?php

namespace App\Filament\Admin\Widgets;

use App\Filament\Admin\Resources\TenantResource;
use App\Models\Tenant;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class TopMarketsByDebtWidget extends BaseWidget
{
    protected static ?string $heading = 'أعلى الأسواق ديوناً';

    protected static ?int $sort = 3;

    protected static bool $isLazy = true;

    protected int | string | array $columnSpan = [
        'md' => 2,
        'xl' => 1,
    ];

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Tenant::query()
                    ->withCount('customers')
                    ->withSum('customers', 'balance')
                    ->orderByDesc('customers_sum_balance')
                    ->limit(8)
            )
            ->paginated(false)
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('السوق')
                    ->searchable(false)
                    ->sortable(false),

                Tables\Columns\TextColumn::make('customers_count')
                    ->label('العملاء')
                    ->alignCenter(),

                Tables\Columns\TextColumn::make('customers_sum_balance')
                    ->label('إجمالي الديون')
                    ->formatStateUsing(fn ($state): string => number_format((int) $state, 0).' د.ع')
                    ->color('danger')
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state?->label() ?? '—'),
            ])
            ->actions([
                Tables\Actions\Action::make('view')
                    ->label('عرض')
                    ->url(fn (Tenant $record): string => TenantResource::getUrl('view', ['record' => $record])),
            ]);
    }
}
