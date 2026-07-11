<?php

namespace App\Filament\Admin\Resources\TenantResource\RelationManagers;

use App\Enums\CustomerStatus;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CustomersRelationManager extends RelationManager
{
    protected static string $relationship = 'customers';

    protected static ?string $title = 'عملاء السوق';

    protected static ?string $modelLabel = 'عميل';

    protected static ?string $pluralModelLabel = 'العملاء';

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        return (string) $ownerRecord->customers()->count();
    }

    public static function getBadgeColor(Model $ownerRecord, string $pageClass): ?string
    {
        if ($ownerRecord->hasReachedCustomerLimit()) {
            return 'danger';
        }

        return 'primary';
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withoutGlobalScope('tenant'))
            ->recordTitleAttribute('name')
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('الاسم')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('phone')
                    ->label('الهاتف')
                    ->searchable()
                    ->copyable(),

                Tables\Columns\TextColumn::make('email')
                    ->label('البريد')
                    ->placeholder('—')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('balance')
                    ->label('الرصيد')
                    ->formatStateUsing(fn ($state): string => number_format((int) $state, 0).' د.ع')
                    ->sortable(),

                Tables\Columns\TextColumn::make('credit_limit')
                    ->label('حد الائتمان')
                    ->formatStateUsing(fn ($state): string => (int) $state > 0
                        ? number_format((int) $state, 0).' د.ع'
                        : '—')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->formatStateUsing(fn (CustomerStatus $state): string => $state->label())
                    ->color(fn (CustomerStatus $state): string => match ($state) {
                        CustomerStatus::Active => 'success',
                        CustomerStatus::Archived => 'gray',
                    }),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('تاريخ الإضافة')
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('الحالة')
                    ->options(collect(CustomerStatus::cases())->mapWithKeys(
                        fn (CustomerStatus $status) => [$status->value => $status->label()]
                    )),
            ])
            ->headerActions([])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->label('عرض')
                    ->modalHeading('تفاصيل العميل')
                    ->infolist(fn (Infolist $infolist): Infolist => $infolist->schema([
                        Infolists\Components\TextEntry::make('name')->label('الاسم'),
                        Infolists\Components\TextEntry::make('phone')->label('الهاتف')->copyable(),
                        Infolists\Components\TextEntry::make('email')->label('البريد')->placeholder('—'),
                        Infolists\Components\TextEntry::make('address')->label('العنوان')->placeholder('—')->columnSpanFull(),
                        Infolists\Components\TextEntry::make('balance')
                            ->label('الرصيد الحالي')
                            ->formatStateUsing(fn ($state): string => number_format((int) $state, 0).' د.ع'),
                        Infolists\Components\TextEntry::make('credit_limit')
                            ->label('حد الائتمان')
                            ->formatStateUsing(fn ($state): string => (int) $state > 0
                                ? number_format((int) $state, 0).' د.ع'
                                : 'غير محدد'),
                        Infolists\Components\TextEntry::make('status')
                            ->label('الحالة')
                            ->badge()
                            ->formatStateUsing(fn (CustomerStatus $state): string => $state->label()),
                        Infolists\Components\TextEntry::make('notes')
                            ->label('ملاحظات')
                            ->placeholder('—')
                            ->columnSpanFull(),
                        Infolists\Components\TextEntry::make('created_at')
                            ->label('تاريخ الإضافة')
                            ->dateTime('Y-m-d H:i'),
                    ])->columns(2)),
            ])
            ->bulkActions([]);
    }
}
