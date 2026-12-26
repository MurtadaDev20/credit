<?php

namespace App\Filament\Admin\Widgets;

use App\Enums\BillingCycle;
use App\Enums\MarketBillingState;
use App\Filament\Admin\Resources\TenantResource;
use App\Models\Tenant;
use App\Services\MarketBillingService;
use App\Support\Money;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Tables;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Support\Carbon;

class MarketBillingWidget extends BaseWidget
{
    protected static ?string $heading = 'من دفع ومن باقٍ عليه';

    protected static ?int $sort = -1;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        $billing = app(MarketBillingService::class);

        return $table
            ->query(fn () => $billing->markets())
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('السوق')
                    ->weight('bold')
                    ->description(fn (Tenant $record): string => ($record->owner_name ?: '—').($record->isActive() ? '' : ' — السوق '.$record->status->label()))
                    ->searchable(['name', 'owner_name', 'phone']),

                Tables\Columns\TextColumn::make('phone')
                    ->label('الهاتف')
                    ->placeholder('—')
                    ->icon('heroicon-m-phone')
                    ->url(fn (Tenant $record): ?string => $record->phone ? 'tel:'.$record->phone : null)
                    ->extraAttributes(['dir' => 'ltr']),

                Tables\Columns\TextColumn::make('billing_state')
                    ->label('الاشتراك')
                    ->badge()
                    ->formatStateUsing(fn (MarketBillingState $state): string => $state->label())
                    ->color(fn (MarketBillingState $state): string => $state->color()),

                Tables\Columns\TextColumn::make('amount_due')
                    ->label('الباقي عليه')
                    ->formatStateUsing(fn (int $state): string => $state > 0 ? Money::format($state) : '—')
                    ->weight('bold')
                    ->color(fn (int $state): ?string => $state > 0 ? 'danger' : null),

                Tables\Columns\TextColumn::make('billing_ends_at')
                    ->label('ينتهي في')
                    ->date('Y-m-d')
                    ->placeholder('—')
                    ->description(fn (Tenant $record): ?string => self::daysLabel($record)),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('billing_state')
                    ->label('عرض')
                    ->placeholder('كل الأسواق')
                    ->options(MarketBillingState::options()),
            ], layout: FiltersLayout::AboveContent)
            ->actions([
                Tables\Actions\Action::make('whatsapp')
                    ->label('واتساب')
                    ->icon('heroicon-m-chat-bubble-left-right')
                    ->color('success')
                    ->visible(fn (Tenant $record): bool => $billing->whatsAppLink($record) !== null)
                    ->url(fn (Tenant $record): ?string => $billing->whatsAppLink($record), shouldOpenInNewTab: true),

                Tables\Actions\Action::make('recordPayment')
                    ->label(fn (Tenant $record): string => $record->billing_state === MarketBillingState::Paid ? 'تجديد مبكر' : 'تسجيل الدفع')
                    ->icon('heroicon-m-banknotes')
                    ->visible(fn (Tenant $record): bool => in_array($record->billing_state, [MarketBillingState::Expired, MarketBillingState::Unpaid, MarketBillingState::Trial], true)
                        || $billing->endsSoon($record))
                    ->modalHeading(fn (Tenant $record): string => 'تسجيل دفع اشتراك '.$record->name)
                    ->modalDescription('سجّل الدفع بعد استلام المبلغ كاملاً. تُحسب المدة من تاريخ اليوم.')
                    ->modalSubmitActionLabel('استلمت المبلغ')
                    ->form([
                        Forms\Components\Radio::make('billing_cycle')
                            ->label('هل تريد التجديد شهرياً أم سنوياً؟')
                            ->options(fn (Tenant $record): array => collect(BillingCycle::cases())->mapWithKeys(
                                fn (BillingCycle $cycle): array => [$cycle->value => $cycle->label().' — '.Money::format($billing->price($record, $cycle))]
                            )->all())
                            ->required()
                            ->in(array_column(BillingCycle::cases(), 'value'))
                            ->live()
                            ->afterStateUpdated(function (?string $state, Forms\Set $set) use ($billing): void {
                                if ($cycle = BillingCycle::tryFrom((string) $state)) {
                                    $set('ends_at', $billing->endDateAfterPayment($cycle)->toDateString());
                                }
                            }),

                        Forms\Components\DatePicker::make('ends_at')
                            ->label('يصبح الاشتراك سارياً لغاية')
                            ->required()
                            ->after('today')
                            ->live(onBlur: true)
                            ->helperText(fn (Tenant $record, ?string $state): ?string => $state && $record->billing_ends_at?->gt(Carbon::parse($state)->endOfDay())
                                ? 'انتبه: الاشتراك الحالي ينتهي في '.$record->billing_ends_at->format('Y-m-d').'، وهذا التاريخ أقرب منه.'
                                : null),
                    ])
                    ->fillForm(fn (Tenant $record): array => [
                        'billing_cycle' => $record->subscription->billing_cycle->value,
                        'ends_at' => $billing->endDateAfterPayment($record->subscription->billing_cycle)->toDateString(),
                    ])
                    ->action(function (Tenant $record, array $data) use ($billing): void {
                        $billing->recordPayment($record, BillingCycle::from($data['billing_cycle']), Carbon::parse($data['ends_at']));

                        Notification::make()->success()->title('تم تسجيل دفع '.$record->name)->send();
                        $this->dispatch('market-billing-updated');
                    }),

                Tables\Actions\Action::make('view')
                    ->label('عرض')
                    ->color('gray')
                    ->url(fn (Tenant $record): string => TenantResource::getUrl('view', ['record' => $record])),
            ])
            ->defaultPaginationPageOption(10)
            ->emptyStateHeading('لا توجد أسواق هنا');
    }

    private static function daysLabel(Tenant $market): ?string
    {
        if (! $market->billing_ends_at || $market->billing_state === MarketBillingState::Cancelled) {
            return null;
        }

        $days = (int) today()->diffInDays($market->billing_ends_at->copy()->startOfDay(), false);

        return match (true) {
            $days < 0 => 'انتهى قبل '.abs($days).' يوم',
            $days === 0 => $market->billing_state === MarketBillingState::Expired ? 'انتهى اليوم' : 'ينتهي اليوم',
            default => 'باقي '.$days.' يوم',
        };
    }
}
