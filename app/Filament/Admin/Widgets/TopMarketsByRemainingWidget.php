<?php

namespace App\Filament\Admin\Widgets;

use App\Filament\Admin\Resources\TenantResource;
use App\Models\Installment;
use App\Models\Tenant;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;

class TopMarketsByRemainingWidget extends BaseWidget
{
    protected static ?string $heading = 'أعلى الأسواق بالمبلغ المتبقي';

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
                    ->withSum(['customers as remaining_total' => fn (Builder $customers) => $customers->where('balance', '>', 0)], 'balance')
                    ->selectSub(
                        Installment::query()
                            ->overdue()
                            ->whereColumn('installments.tenant_id', 'tenants.id')
                            ->selectRaw('sum(amount - paid_amount)'),
                        'overdue_total',
                    )
                    ->orderByDesc('remaining_total')
                    ->limit(8)
            )
            ->paginated(false)
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('السوق')
                    ->searchable(false)
                    ->sortable(false),

                Tables\Columns\TextColumn::make('remaining_total')
                    ->label('إجمالي المتبقي')
                    ->default(0)
                    ->formatStateUsing(fn ($state): string => number_format((int) $state, 0).' د.ع')
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('overdue_total')
                    ->label('المتأخر')
                    ->default(0)
                    ->formatStateUsing(fn ($state): string => number_format((int) $state, 0).' د.ع')
                    ->color('danger'),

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
