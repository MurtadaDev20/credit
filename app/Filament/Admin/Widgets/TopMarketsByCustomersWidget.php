<?php

namespace App\Filament\Admin\Widgets;

use App\Filament\Admin\Resources\TenantResource;
use App\Models\Tenant;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class TopMarketsByCustomersWidget extends BaseWidget
{
    protected static ?string $heading = 'أعلى الأسواق بعدد العملاء';

    protected static ?int $sort = 4;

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
                    ->with(['subscription.plan'])
                    ->orderByDesc('customers_count')
                    ->limit(8)
            )
            ->paginated(false)
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('السوق'),

                Tables\Columns\TextColumn::make('customers_count')
                    ->label('العملاء')
                    ->alignCenter()
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('subscription.plan.name')
                    ->label('الخطة')
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('usage')
                    ->label('الاستخدام')
                    ->state(fn (Tenant $record): string => $record->customerUsageLabel()),
            ])
            ->actions([
                Tables\Actions\Action::make('view')
                    ->label('عرض')
                    ->url(fn (Tenant $record): string => TenantResource::getUrl('view', ['record' => $record])),
            ]);
    }
}
