<?php

namespace App\Filament\Tenant\Resources\InvoiceResource\Pages;

use App\Enums\InvoiceStatus;
use App\Filament\Tenant\Resources\InvoiceResource;
use App\Services\InvoiceService;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewInvoice extends ViewRecord
{
    protected static string $resource = InvoiceResource::class;

    protected function getHeaderActions(): array
    {
        $tenant = \Filament\Facades\Filament::getTenant();

        return [
            Actions\Action::make('print')
                ->label('طباعة PDF')
                ->icon('heroicon-o-printer')
                ->color('gray')
                ->url(fn (): string => route('tenant.invoices.pdf', [
                    'tenant' => $tenant,
                    'invoice' => $this->record,
                ]))
                ->openUrlInNewTab(),
            Actions\Action::make('cancel')
                ->label('إلغاء الفاتورة')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading('إلغاء الفاتورة')
                ->modalDescription('هل أنت متأكد من إلغاء هذه الفاتورة؟')
                ->visible(fn (): bool => $this->record->status === InvoiceStatus::Confirmed)
                ->action(function (): void {
                    app(InvoiceService::class)->cancel($this->record);

                    Notification::make()
                        ->title('تم إلغاء الفاتورة')
                        ->success()
                        ->send();

                    $this->refreshFormData(['status']);
                }),
        ];
    }
}
