<?php

namespace App\Filament\Admin\Widgets;

use App\Filament\Admin\Resources\TenantResource;
use App\Models\Tenant;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class RecentMarketsWidget extends BaseWidget
{
    protected static ?string $heading = 'أحدث الأسواق المسجّلة';

    protected static ?int $sort = 5;

    protected static bool $isLazy = true;

    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Tenant::query()
                    ->with(['subscription.plan'])
                    ->withCount('customers')
                    ->latest()
                    ->limit(6)
            )
            ->paginated(false)
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('السوق')
                    ->description(fn (Tenant $record): string => $record->slug),

                Tables\Columns\TextColumn::make('owner_name')
                    ->label('المالك')
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('subscription.plan.name')
                    ->label('الخطة')
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('subscription.status')
                    ->label('الاشتراك')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state?->label() ?? '—'),

                Tables\Columns\TextColumn::make('customers_count')
                    ->label('العملاء')
                    ->alignCenter(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('تاريخ التسجيل')
                    ->dateTime('Y-m-d H:i')
                    ->sortable(false),
            ])
            ->actions([
                Tables\Actions\Action::make('view')
                    ->label('عرض')
                    ->url(fn (Tenant $record): string => TenantResource::getUrl('view', ['record' => $record])),
            ]);
    }
}
