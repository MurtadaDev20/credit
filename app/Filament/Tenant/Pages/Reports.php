<?php

namespace App\Filament\Tenant\Pages;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use Filament\Forms;
use Filament\Pages\Page;
use Filament\Resources\Components\Tab;
use Filament\Resources\Concerns\HasTabs;
use Filament\Tables;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class Reports extends Page implements HasTable
{
    use HasTabs;
    use Tables\Concerns\InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-chart-bar-square';

    protected static ?string $navigationLabel = 'التقارير';

    protected static ?string $title = 'التقارير';

    protected static ?string $navigationGroup = 'المبيعات';

    protected static ?int $navigationSort = 3;

    protected static string $view = 'filament.tenant.pages.reports';

    public function mount(): void
    {
        $this->loadDefaultActiveTab();
    }

    protected function getHeaderActions(): array
    {
        $tenant = \Filament\Facades\Filament::getTenant();
        $tab = $this->activeTab ?? 'debts';

        return [
            \Filament\Actions\Action::make('exportPdf')
                ->label('تصدير PDF')
                ->icon('heroicon-o-document-arrow-down')
                ->color('gray')
                ->url(fn (): string => route('tenant.reports.pdf', ['tenant' => $tenant, 'type' => $tab]))
                ->openUrlInNewTab(),
            \Filament\Actions\Action::make('exportExcel')
                ->label('تصدير Excel')
                ->icon('heroicon-o-table-cells')
                ->color('success')
                ->url(fn (): string => route('tenant.reports.excel', ['tenant' => $tenant, 'type' => $tab])),
        ];
    }

    public function getTabs(): array
    {
        return [
            'debts' => Tab::make('الديون'),
            'collections' => Tab::make('التحصيل'),
            'sales' => Tab::make('المبيعات'),
        ];
    }

    public function updatedActiveTab(): void
    {
        $this->resetTable();
    }

    protected function getTableQuery(): Builder
    {
        return match ($this->activeTab) {
            'collections' => Payment::query()
                ->where('status', PaymentStatus::Completed)
                ->latest('paid_at'),
            'sales' => Invoice::query()
                ->where('status', InvoiceStatus::Confirmed)
                ->latest(),
            default => Customer::query()
                ->where('balance', '>', 0)
                ->orderByDesc('balance'),
        };
    }

    public function table(Table $table): Table
    {
        return match ($this->activeTab) {
            'collections' => $table
                ->columns([
                    Tables\Columns\TextColumn::make('payment_number')
                        ->label('رقم الدفعة')
                        ->searchable(),
                    Tables\Columns\TextColumn::make('customer.name')
                        ->label('العميل')
                        ->searchable(),
                    Tables\Columns\TextColumn::make('amount')
                        ->label('المبلغ')
                        ->money('SAR')
                        ->summarize(Tables\Columns\Summarizers\Sum::make()->money('SAR')->label('الإجمالي')),
                    Tables\Columns\TextColumn::make('method')
                        ->label('طريقة الدفع')
                        ->badge()
                        ->formatStateUsing(fn (PaymentMethod $state): string => $state->label()),
                    Tables\Columns\TextColumn::make('paid_at')
                        ->label('تاريخ الدفع')
                        ->dateTime('Y-m-d H:i')
                        ->sortable(),
                ])
                ->filters([
                    Tables\Filters\Filter::make('paid_at')
                        ->form([
                            Forms\Components\DatePicker::make('from')
                                ->label('من'),
                            Forms\Components\DatePicker::make('until')
                                ->label('إلى'),
                        ])
                        ->query(function (Builder $query, array $data): Builder {
                            return $query
                                ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('paid_at', '>=', $date))
                                ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('paid_at', '<=', $date));
                        }),
                ]),
            'sales' => $table
                ->columns([
                    Tables\Columns\TextColumn::make('invoice_number')
                        ->label('رقم الفاتورة')
                        ->searchable(),
                    Tables\Columns\TextColumn::make('customer.name')
                        ->label('العميل')
                        ->searchable(),
                    Tables\Columns\TextColumn::make('total')
                        ->label('الإجمالي')
                        ->money('SAR')
                        ->summarize(Tables\Columns\Summarizers\Sum::make()->money('SAR')->label('الإجمالي')),
                    Tables\Columns\TextColumn::make('paid_amount')
                        ->label('المدفوع')
                        ->money('SAR'),
                    Tables\Columns\TextColumn::make('remaining_amount')
                        ->label('المتبقي')
                        ->money('SAR'),
                    Tables\Columns\TextColumn::make('created_at')
                        ->label('التاريخ')
                        ->dateTime('Y-m-d')
                        ->sortable(),
                ]),
            default => $table
                ->columns([
                    Tables\Columns\TextColumn::make('name')
                        ->label('العميل')
                        ->searchable(),
                    Tables\Columns\TextColumn::make('phone')
                        ->label('الهاتف'),
                    Tables\Columns\TextColumn::make('balance')
                        ->label('الرصيد')
                        ->money('SAR')
                        ->sortable()
                        ->summarize(Tables\Columns\Summarizers\Sum::make()->money('SAR')->label('إجمالي الديون')),
                    Tables\Columns\TextColumn::make('credit_limit')
                        ->label('حد الائتمان')
                        ->money('SAR'),
                ]),
        };
    }
}
