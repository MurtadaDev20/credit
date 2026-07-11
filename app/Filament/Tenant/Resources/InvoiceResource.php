<?php

namespace App\Filament\Tenant\Resources;

use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Filament\Tenant\Resources\InvoiceResource\Pages;
use App\Filament\Tenant\Resources\InvoiceResource\RelationManagers\ItemsRelationManager;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Product;
use App\Services\InvoiceService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class InvoiceResource extends Resource
{
    protected static ?string $model = Invoice::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationGroup = 'المبيعات';

    protected static ?string $modelLabel = 'فاتورة';

    protected static ?string $pluralModelLabel = 'الفواتير';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('بيانات الفاتورة')
                    ->schema([
                        Forms\Components\Select::make('customer_id')
                            ->label('العميل')
                            ->relationship('customer', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\Select::make('type')
                            ->label('نوع الفاتورة')
                            ->options(collect(InvoiceType::cases())->mapWithKeys(
                                fn (InvoiceType $type) => [$type->value => $type->label()]
                            ))
                            ->default(InvoiceType::Credit->value)
                            ->required()
                            ->live(),
                        Forms\Components\DatePicker::make('due_date')
                            ->label('تاريخ الاستحقاق')
                            ->visible(fn (Get $get): bool => in_array($get('type'), [InvoiceType::Credit->value, InvoiceType::Mixed->value], true)),
                        Forms\Components\TextInput::make('discount_amount')
                            ->label('خصم إضافي')
                            ->numeric()
                            ->default(0)
                            ->prefix('ر.س'),
                        Forms\Components\TextInput::make('paid_amount')
                            ->label('المبلغ المدفوع')
                            ->numeric()
                            ->default(0)
                            ->prefix('ر.س')
                            ->visible(fn (Get $get): bool => in_array($get('type'), [InvoiceType::Mixed->value, InvoiceType::Cash->value], true)),
                        Forms\Components\Textarea::make('notes')
                            ->label('ملاحظات')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Forms\Components\Section::make('بنود الفاتورة')
                    ->schema([
                        Forms\Components\Repeater::make('items')
                            ->label('البنود')
                            ->schema([
                                Forms\Components\Select::make('product_id')
                                    ->label('المنتج')
                                    ->options(fn () => Product::query()->where('is_active', true)->pluck('name', 'id'))
                                    ->searchable()
                                    ->live()
                                    ->afterStateUpdated(function (?string $state, Set $set): void {
                                        if (! $state) {
                                            return;
                                        }

                                        $product = Product::query()->find($state);

                                        if ($product) {
                                            $set('description', $product->name);
                                            $set('unit_price', $product->price);
                                        }
                                    }),
                                Forms\Components\TextInput::make('description')
                                    ->label('الوصف')
                                    ->required()
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('quantity')
                                    ->label('الكمية')
                                    ->numeric()
                                    ->default(1)
                                    ->required(),
                                Forms\Components\TextInput::make('unit_price')
                                    ->label('سعر الوحدة')
                                    ->numeric()
                                    ->required()
                                    ->prefix('ر.س'),
                                Forms\Components\TextInput::make('discount')
                                    ->label('الخصم')
                                    ->numeric()
                                    ->default(0)
                                    ->prefix('ر.س'),
                                Forms\Components\TextInput::make('tax_rate')
                                    ->label('نسبة الضريبة %')
                                    ->numeric()
                                    ->default(0),
                            ])
                            ->columns(3)
                            ->minItems(1)
                            ->required()
                            ->columnSpanFull(),
                    ])
                    ->visible(fn (?Invoice $record): bool => $record === null),
            ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('بيانات الفاتورة')
                    ->schema([
                        Infolists\Components\TextEntry::make('invoice_number')
                            ->label('رقم الفاتورة'),
                        Infolists\Components\TextEntry::make('customer.name')
                            ->label('العميل'),
                        Infolists\Components\TextEntry::make('type')
                            ->label('النوع')
                            ->badge()
                            ->formatStateUsing(fn (InvoiceType $state): string => $state->label()),
                        Infolists\Components\TextEntry::make('status')
                            ->label('الحالة')
                            ->badge()
                            ->formatStateUsing(fn (InvoiceStatus $state): string => $state->label()),
                        Infolists\Components\TextEntry::make('subtotal')
                            ->label('المجموع الفرعي')
                            ->money('SAR'),
                        Infolists\Components\TextEntry::make('discount_amount')
                            ->label('الخصم')
                            ->money('SAR'),
                        Infolists\Components\TextEntry::make('tax_amount')
                            ->label('الضريبة')
                            ->money('SAR'),
                        Infolists\Components\TextEntry::make('total')
                            ->label('الإجمالي')
                            ->money('SAR'),
                        Infolists\Components\TextEntry::make('paid_amount')
                            ->label('المدفوع')
                            ->money('SAR'),
                        Infolists\Components\TextEntry::make('remaining_amount')
                            ->label('المتبقي')
                            ->money('SAR')
                            ->color('danger'),
                        Infolists\Components\TextEntry::make('due_date')
                            ->label('تاريخ الاستحقاق')
                            ->date('Y-m-d'),
                        Infolists\Components\TextEntry::make('notes')
                            ->label('ملاحظات')
                            ->columnSpanFull(),
                    ])
                    ->columns(3),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('invoice_number')
                    ->label('رقم الفاتورة')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('customer.name')
                    ->label('العميل')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('type')
                    ->label('النوع')
                    ->badge()
                    ->formatStateUsing(fn (InvoiceType $state): string => $state->label()),
                Tables\Columns\TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->formatStateUsing(fn (InvoiceStatus $state): string => $state->label()),
                Tables\Columns\TextColumn::make('total')
                    ->label('الإجمالي')
                    ->money('SAR')
                    ->sortable(),
                Tables\Columns\TextColumn::make('remaining_amount')
                    ->label('المتبقي')
                    ->money('SAR')
                    ->sortable()
                    ->color('danger'),
                Tables\Columns\TextColumn::make('due_date')
                    ->label('الاستحقاق')
                    ->date('Y-m-d')
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('التاريخ')
                    ->dateTime('Y-m-d')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->label('النوع')
                    ->options(collect(InvoiceType::cases())->mapWithKeys(
                        fn (InvoiceType $type) => [$type->value => $type->label()]
                    )),
                Tables\Filters\SelectFilter::make('status')
                    ->label('الحالة')
                    ->options(collect(InvoiceStatus::cases())->mapWithKeys(
                        fn (InvoiceStatus $status) => [$status->value => $status->label()]
                    )),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
            ])
            ->bulkActions([])
            ->defaultSort('created_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            ItemsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInvoices::route('/'),
            'create' => Pages\CreateInvoice::route('/create'),
            'view' => Pages\ViewInvoice::route('/{record}'),
            'edit' => Pages\EditInvoice::route('/{record}/edit'),
        ];
    }
}
