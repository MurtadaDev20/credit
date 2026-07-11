<?php

namespace App\Filament\Tenant\Resources\CustomerResource\RelationManagers;

use App\Enums\LedgerEntryType;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class LedgerEntriesRelationManager extends RelationManager
{
    protected static string $relationship = 'ledgerEntries';

    protected static ?string $title = 'سجل الحركات';

    protected static ?string $modelLabel = 'حركة';

    protected static ?string $pluralModelLabel = 'سجل الحركات';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('description')
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label('التاريخ')
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('type')
                    ->label('النوع')
                    ->badge()
                    ->formatStateUsing(fn (LedgerEntryType $state): string => $state->label()),
                Tables\Columns\TextColumn::make('description')
                    ->label('الوصف')
                    ->limit(50),
                Tables\Columns\TextColumn::make('debit')
                    ->label('مدين')
                    ->money('SAR')
                    ->color('danger'),
                Tables\Columns\TextColumn::make('credit')
                    ->label('دائن')
                    ->money('SAR')
                    ->color('success'),
                Tables\Columns\TextColumn::make('balance_after')
                    ->label('الرصيد بعد')
                    ->money('SAR'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([])
            ->headerActions([])
            ->actions([])
            ->bulkActions([]);
    }
}
