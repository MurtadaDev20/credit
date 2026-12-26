<?php

namespace App\Filament\Admin\Resources;

use App\Enums\BillingCycle;
use App\Enums\SubscriptionStatus;
use App\Enums\TenantStatus;
use App\Filament\Admin\Resources\TenantResource\Pages;
use App\Filament\Admin\Resources\TenantResource\RelationManagers;
use App\Models\Plan;
use App\Models\Tenant;
use App\Services\TenantService;
use App\Services\UserAccountService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;

class TenantResource extends Resource
{
    protected static ?string $model = Tenant::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?string $navigationGroup = 'إدارة المنصة';

    protected static ?string $modelLabel = 'سوق';

    protected static ?string $pluralModelLabel = 'الأسواق';

    protected static ?string $navigationLabel = 'الأسواق';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('بيانات السوق')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('اسم السوق')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Forms\Set $set, ?string $state, string $operation): void {
                                if ($operation === 'create' && filled($state)) {
                                    $set('slug', Str::slug($state));
                                }
                            }),

                        Forms\Components\TextInput::make('owner_name')
                            ->label('اسم المالك')
                            ->maxLength(255),

                        Forms\Components\TextInput::make('slug')
                            ->label('المعرّف')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->alphaDash(),

                        Forms\Components\TextInput::make('email')
                            ->label('البريد الإلكتروني')
                            ->email()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('phone')
                            ->label('رقم هاتف المالك')
                            ->helperText('يُستخدم لتسجيل الدخول')
                            ->tel()
                            ->required()
                            ->maxLength(255)
                            ->visibleOn('create'),

                        Forms\Components\Textarea::make('address')
                            ->label('العنوان')
                            ->rows(3)
                            ->columnSpanFull(),

                        Forms\Components\FileUpload::make('logo')
                            ->label('الشعار')
                            ->image()
                            ->directory('tenants/logos')
                            ->visibility('public')
                            ->columnSpanFull(),

                        Forms\Components\Select::make('status')
                            ->label('الحالة')
                            ->options(collect(TenantStatus::cases())->mapWithKeys(
                                fn (TenantStatus $status) => [$status->value => $status->label()]
                            ))
                            ->default(TenantStatus::Active->value)
                            ->required()
                            ->native(false),

                        Forms\Components\TextInput::make('notification_days_before_expiry')
                            ->label('أيام التنبيه قبل انتهاء الاشتراك')
                            ->numeric()
                            ->default(7)
                            ->minValue(1)
                            ->maxValue(90),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('الاشتراك')
                    ->description('اختياري — يمكن تعيين خطة عند الإنشاء')
                    ->schema([
                        Forms\Components\Select::make('plan_id')
                            ->label('الخطة')
                            ->options(fn (): array => Plan::query()
                                ->where('is_active', true)
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable()
                            ->preload()
                            ->native(false),

                        Forms\Components\Select::make('billing_cycle')
                            ->label('دورة الفوترة')
                            ->options(collect(BillingCycle::cases())->mapWithKeys(
                                fn (BillingCycle $cycle) => [$cycle->value => $cycle->label()]
                            ))
                            ->default(BillingCycle::Monthly->value)
                            ->native(false),
                    ])
                    ->columns(2)
                    ->visibleOn('create'),

                Forms\Components\Section::make('مالك السوق')
                    ->description('كلمة المرور المؤقتة — يُجبر المالك على تغييرها عند أول دخول')
                    ->schema([
                        Forms\Components\TextInput::make('owner_password')
                            ->label('كلمة المرور المؤقتة')
                            ->password()
                            ->revealable()
                            ->minLength(6)
                            ->default(fn () => UserAccountService::temporaryPassword())
                            ->required()
                            ->dehydrated(fn (?string $state): bool => filled($state)),
                    ])
                    ->visibleOn('create'),

                Forms\Components\Section::make('حساب مالك السوق')
                    ->description('إدارة بيانات الدخول — للمدير فقط')
                    ->schema([
                        Forms\Components\TextInput::make('phone')
                            ->label('رقم الهاتف (للدخول)')
                            ->helperText('يستخدمه مالك السوق لتسجيل الدخول')
                            ->tel()
                            ->required()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('owner_password')
                            ->label('كلمة مرور جديدة')
                            ->password()
                            ->revealable()
                            ->minLength(6)
                            ->dehydrated(fn (?string $state): bool => filled($state)),

                        Forms\Components\Toggle::make('owner_must_change_password')
                            ->label('إجبار تغيير كلمة المرور عند الدخول')
                            ->default(false),

                        Forms\Components\Toggle::make('owner_is_active')
                            ->label('الحساب نشط')
                            ->default(true),
                    ])
                    ->columns(2)
                    ->visibleOn('edit'),

                Forms\Components\Section::make('الاشتراك')
                    ->schema([
                        Forms\Components\Select::make('subscription_plan_id')
                            ->label('الخطة')
                            ->options(fn (): array => Plan::query()
                                ->where('is_active', true)
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable()
                            ->preload()
                            ->native(false),

                        Forms\Components\Select::make('subscription_status')
                            ->label('حالة الاشتراك')
                            ->options(collect(SubscriptionStatus::cases())->mapWithKeys(
                                fn (SubscriptionStatus $status) => [$status->value => $status->label()]
                            ))
                            ->native(false),

                        Forms\Components\Select::make('subscription_billing_cycle')
                            ->label('دورة الفوترة')
                            ->options(collect(BillingCycle::cases())->mapWithKeys(
                                fn (BillingCycle $cycle) => [$cycle->value => $cycle->label()]
                            ))
                            ->native(false),

                        Forms\Components\DateTimePicker::make('subscription_starts_at')
                            ->label('تاريخ البداية')
                            ->native(false),

                        Forms\Components\DateTimePicker::make('subscription_ends_at')
                            ->label('تاريخ الانتهاء')
                            ->native(false)
                            ->required(),
                    ])
                    ->columns(2)
                    ->visibleOn('edit'),

                Forms\Components\Section::make('حدود العملاء')
                    ->description('يمكنك تجاوز حد الخطة وتعيين حد يدوي لهذا السوق')
                    ->schema([
                        Forms\Components\TextInput::make('max_customers_override')
                            ->label('حد العملاء (يدوي)')
                            ->numeric()
                            ->minValue(1)
                            ->nullable()
                            ->helperText(function (?Tenant $record): string {
                                $planMax = $record?->subscription?->plan?->max_customers;

                                return $planMax
                                    ? "اتركه فارغاً لاستخدام حد الخطة ({$planMax} عميل)"
                                    : 'اتركه فارغاً إذا لا توجد خطة';
                            }),

                        Forms\Components\Placeholder::make('customers_usage')
                            ->label('الاستخدام الحالي')
                            ->content(function (?Tenant $record): string {
                                if (! $record) {
                                    return '—';
                                }

                                $record->loadCount('customers');

                                return $record->customerUsageLabel().' عميل';
                            }),
                    ])
                    ->columns(2)
                    ->visibleOn('edit'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('logo')
                    ->label('الشعار')
                    ->circular(),

                Tables\Columns\TextColumn::make('name')
                    ->label('الاسم')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('slug')
                    ->label('المعرّف')
                    ->searchable()
                    ->sortable()
                    ->copyable(),

                Tables\Columns\TextColumn::make('email')
                    ->label('البريد')
                    ->searchable(),

                Tables\Columns\TextColumn::make('phone')
                    ->label('الهاتف')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->formatStateUsing(fn (TenantStatus $state): string => $state->label())
                    ->color(fn (TenantStatus $state): string => match ($state) {
                        TenantStatus::Active => 'success',
                        TenantStatus::Suspended => 'warning',
                        TenantStatus::Inactive => 'gray',
                    }),

                Tables\Columns\TextColumn::make('subscription.plan.name')
                    ->label('الخطة')
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('customers_count')
                    ->label('العملاء')
                    ->counts('customers')
                    ->formatStateUsing(fn (int $state, Tenant $record): string => $record->customerUsageLabel())
                    ->badge()
                    ->color(function (int $state, Tenant $record): string {
                        $max = $record->effectiveMaxCustomers();

                        if ($max === null) {
                            return 'gray';
                        }

                        if ($state >= $max) {
                            return 'danger';
                        }

                        if ($state >= (int) ($max * 0.9)) {
                            return 'warning';
                        }

                        return 'success';
                    })
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('تاريخ الإنشاء')
                    ->dateTime('Y-m-d H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->defaultPaginationPageOption(10)
            ->deferLoading()
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('الحالة')
                    ->options(collect(TenantStatus::cases())->mapWithKeys(
                        fn (TenantStatus $status) => [$status->value => $status->label()]
                    )),

                Tables\Filters\TrashedFilter::make()
                    ->label('المحذوفون'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->label('عرض'),

                Tables\Actions\EditAction::make()
                    ->label('تعديل'),

                Tables\Actions\Action::make('suspend')
                    ->label('إيقاف')
                    ->icon('heroicon-o-pause-circle')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('إيقاف المستأجر')
                    ->modalDescription('هل أنت متأكد من إيقاف هذا المستأجر؟')
                    ->visible(fn (Tenant $record): bool => $record->status === TenantStatus::Active)
                    ->action(fn (Tenant $record) => app(TenantService::class)->suspend($record)),

                Tables\Actions\Action::make('activate')
                    ->label('تفعيل')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('تفعيل المستأجر')
                    ->modalDescription('هل أنت متأكد من تفعيل هذا المستأجر؟')
                    ->visible(fn (Tenant $record): bool => $record->status !== TenantStatus::Active)
                    ->action(fn (Tenant $record) => app(TenantService::class)->activate($record)),

                Tables\Actions\DeleteAction::make()
                    ->label('حذف'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->label('حذف المحدد'),
                    Tables\Actions\ForceDeleteBulkAction::make()
                        ->label('حذف نهائي'),
                    Tables\Actions\RestoreBulkAction::make()
                        ->label('استعادة'),
                ]),
            ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('بيانات المستأجر')
                    ->schema([
                        Infolists\Components\ImageEntry::make('logo')
                            ->label('الشعار')
                            ->circular(),

                        Infolists\Components\TextEntry::make('name')
                            ->label('الاسم'),

                        Infolists\Components\TextEntry::make('slug')
                            ->label('المعرّف')
                            ->copyable(),

                        Infolists\Components\TextEntry::make('email')
                            ->label('البريد الإلكتروني'),

                        Infolists\Components\TextEntry::make('phone')
                            ->label('رقم هاتف المالك')
                            ->copyable(),

                        Infolists\Components\TextEntry::make('address')
                            ->label('العنوان')
                            ->columnSpanFull(),

                        Infolists\Components\TextEntry::make('status')
                            ->label('الحالة')
                            ->badge()
                            ->formatStateUsing(fn (TenantStatus $state): string => $state->label())
                            ->color(fn (TenantStatus $state): string => match ($state) {
                                TenantStatus::Active => 'success',
                                TenantStatus::Suspended => 'warning',
                                TenantStatus::Inactive => 'gray',
                            }),
                    ])
                    ->columns(2),

                Infolists\Components\Section::make('مالك السوق')
                    ->schema([
                        Infolists\Components\TextEntry::make('owner_name')
                            ->label('اسم المالك')
                            ->placeholder('—'),

                        Infolists\Components\IconEntry::make('marketOwner.is_active')
                            ->label('الحساب نشط')
                            ->boolean(),

                        Infolists\Components\IconEntry::make('marketOwner.must_change_password')
                            ->label('يجب تغيير كلمة المرور')
                            ->boolean(),
                    ])
                    ->columns(2),

                Infolists\Components\Section::make('الموظفون')
                    ->schema([
                        Infolists\Components\TextEntry::make('staff_usage')
                            ->label('المستخدمون النشطون (مع المالك)')
                            ->state(fn (Tenant $record): string => $record->staffUsageLabel()),

                        Infolists\Components\RepeatableEntry::make('employees')
                            ->label('الموظفون')
                            ->placeholder('لا يوجد موظفون')
                            ->schema([
                                Infolists\Components\TextEntry::make('name')
                                    ->label('الاسم'),

                                Infolists\Components\TextEntry::make('phone')
                                    ->label('رقم الهاتف')
                                    ->copyable(),

                                Infolists\Components\IconEntry::make('is_active')
                                    ->label('الحساب نشط')
                                    ->boolean(),
                            ])
                            ->columns(3),
                    ]),

                Infolists\Components\Section::make('الاشتراك الحالي')
                    ->schema([
                        Infolists\Components\TextEntry::make('subscription.plan.name')
                            ->label('الخطة')
                            ->placeholder('—'),

                        Infolists\Components\TextEntry::make('subscription.status')
                            ->label('حالة الاشتراك')
                            ->badge()
                            ->formatStateUsing(fn ($state) => $state?->label())
                            ->placeholder('—'),

                        Infolists\Components\TextEntry::make('subscription.billing_cycle')
                            ->label('دورة الفوترة')
                            ->formatStateUsing(fn ($state) => $state?->label())
                            ->placeholder('—'),

                        Infolists\Components\TextEntry::make('subscription.ends_at')
                            ->label('تاريخ الانتهاء')
                            ->dateTime('Y-m-d H:i')
                            ->placeholder('—'),
                    ])
                    ->columns(2),

                Infolists\Components\Section::make('العملاء')
                    ->schema([
                        Infolists\Components\TextEntry::make('customers_count')
                            ->label('عدد العملاء')
                            ->formatStateUsing(fn (int $state, Tenant $record): string => $record->customerUsageLabel()),

                        Infolists\Components\TextEntry::make('subscription.plan.max_customers')
                            ->label('حد الخطة')
                            ->formatStateUsing(fn ($state) => $state ? (int) $state.' عميل' : '—'),

                        Infolists\Components\TextEntry::make('settings.max_customers_override')
                            ->label('الحد اليدوي')
                            ->formatStateUsing(fn ($state) => $state ? (int) $state.' عميل' : '— (يُستخدم حد الخطة)'),

                        Infolists\Components\TextEntry::make('effective_max_customers')
                            ->label('الحد الفعلي المطبّق')
                            ->state(fn (Tenant $record): string => ($max = $record->effectiveMaxCustomers()) !== null
                                ? $max.' عميل'
                                : 'غير محدد'),

                        Infolists\Components\TextEntry::make('customer_limit_status')
                            ->label('حالة الحد')
                            ->badge()
                            ->state(fn (Tenant $record): string => $record->hasReachedCustomerLimit()
                                ? 'وصل للحد'
                                : 'متاح')
                            ->color(fn (Tenant $record): string => $record->hasReachedCustomerLimit()
                                ? 'danger'
                                : 'success'),
                    ])
                    ->columns(2),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\CustomersRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTenants::route('/'),
            'create' => Pages\CreateTenant::route('/create'),
            'view' => Pages\ViewTenant::route('/{record}'),
            'edit' => Pages\EditTenant::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['subscription.plan'])
            ->withCount('customers')
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
