<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\PlanResource\Pages;
use App\Models\Plan;
use App\Support\Money;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Support\RawJs;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class PlanResource extends Resource
{
    protected static ?string $model = Plan::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationGroup = 'الاشتراكات';

    protected static ?string $modelLabel = 'خطة';

    protected static ?string $pluralModelLabel = 'الخطط';

    protected static ?string $navigationLabel = 'الخطط';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('معلومات الخطة')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('الاسم')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Forms\Set $set, ?string $state, string $operation): void {
                                if ($operation === 'create' && filled($state)) {
                                    $set('slug', Str::slug($state));
                                }
                            }),

                        Forms\Components\TextInput::make('slug')
                            ->label('المعرّف')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->alphaDash(),

                        Forms\Components\Textarea::make('description')
                            ->label('الوصف')
                            ->rows(3)
                            ->columnSpanFull(),

                        Forms\Components\Toggle::make('is_active')
                            ->label('نشطة')
                            ->default(true),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('الأسعار')
                    ->schema([
                        Forms\Components\TextInput::make('price_monthly')
                            ->label('السعر الشهري')
                            ->numeric()
                            ->mask(RawJs::make('$money($input)'))
                            ->stripCharacters(',')
                            ->formatStateUsing(fn ($state): string => number_format((float) $state, fmod((float) $state, 1.0) === 0.0 ? 0 : 2))
                            ->prefix('د.ع')
                            ->default(0)
                            ->required(),

                        Forms\Components\TextInput::make('price_yearly')
                            ->label('السعر السنوي')
                            ->numeric()
                            ->mask(RawJs::make('$money($input)'))
                            ->stripCharacters(',')
                            ->formatStateUsing(fn ($state): string => number_format((float) $state, fmod((float) $state, 1.0) === 0.0 ? 0 : 2))
                            ->prefix('د.ع')
                            ->default(0)
                            ->required(),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('الحدود')
                    ->schema([
                        Forms\Components\TextInput::make('max_users')
                            ->label('الحد الأقصى للمستخدمين')
                            ->helperText('مالك السوق مع موظفيه النشطين')
                            ->numeric()
                            ->default(5)
                            ->required()
                            ->minValue(1),

                        Forms\Components\TextInput::make('max_customers')
                            ->label('الحد الأقصى للعملاء')
                            ->numeric()
                            ->default(100)
                            ->required()
                            ->minValue(1),

                        Forms\Components\TextInput::make('max_invoices')
                            ->label('الحد الأقصى للفواتير')
                            ->numeric()
                            ->default(500)
                            ->required()
                            ->minValue(1),

                        Forms\Components\TextInput::make('trial_days')
                            ->label('أيام التجربة')
                            ->numeric()
                            ->default(14)
                            ->required()
                            ->minValue(0),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('الميزات')
                    ->schema([
                        Forms\Components\KeyValue::make('features')
                            ->label('الميزات')
                            ->keyLabel('الميزة')
                            ->valueLabel('القيمة')
                            ->reorderable()
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('الاسم')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('slug')
                    ->label('المعرّف')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('price_monthly')
                    ->label('السعر الشهري')
                    ->formatStateUsing(fn ($state): string => Money::format($state))
                    ->sortable(),

                Tables\Columns\TextColumn::make('price_yearly')
                    ->label('السعر السنوي')
                    ->formatStateUsing(fn ($state): string => Money::format($state))
                    ->sortable(),

                Tables\Columns\TextColumn::make('max_users')
                    ->label('المستخدمون')
                    ->sortable(),

                Tables\Columns\TextColumn::make('max_customers')
                    ->label('العملاء')
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('trial_days')
                    ->label('أيام التجربة')
                    ->sortable(),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('نشطة')
                    ->boolean(),

                Tables\Columns\TextColumn::make('subscriptions_count')
                    ->label('الاشتراكات')
                    ->counts('subscriptions')
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('تاريخ الإنشاء')
                    ->dateTime('Y-m-d H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('نشطة')
                    ->placeholder('الكل')
                    ->trueLabel('نشطة فقط')
                    ->falseLabel('غير نشطة فقط'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->label('تعديل'),

                Tables\Actions\DeleteAction::make()
                    ->label('حذف'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->label('حذف المحدد'),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPlans::route('/'),
            'create' => Pages\CreatePlan::route('/create'),
            'edit' => Pages\EditPlan::route('/{record}/edit'),
        ];
    }
}
