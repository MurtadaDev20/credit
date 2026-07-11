<?php

namespace App\Filament\Tenant\Resources\InvoiceResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    protected static ?string $title = 'بنود الفاتورة';

    protected static ?string $modelLabel = 'بند';

    protected static ?string $pluralModelLabel = 'البنود';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('description')
            ->columns([
                Tables\Columns\TextColumn::make('product.name')
                    ->label('المنتج')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('description')
                    ->label('الوصف'),
                Tables\Columns\TextColumn::make('quantity')
                    ->label('الكمية'),
                Tables\Columns\TextColumn::make('unit_price')
                    ->label('سعر الوحدة')
                    ->money('SAR'),
                Tables\Columns\TextColumn::make('discount')
                    ->label('الخصم')
                    ->money('SAR'),
                Tables\Columns\TextColumn::make('tax_rate')
                    ->label('الضريبة %')
                    ->suffix('%'),
                Tables\Columns\TextColumn::make('total')
                    ->label('الإجمالي')
                    ->money('SAR'),
            ])
            ->headerActions([])
            ->actions([])
            ->bulkActions([]);
    }
}
