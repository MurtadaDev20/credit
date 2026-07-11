<?php

namespace App\Filament\Tenant\Resources\PaymentResource\Pages;

use App\Enums\PaymentStatus;
use App\Filament\Tenant\Resources\PaymentResource;
use App\Services\PaymentService;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewPayment extends ViewRecord
{
    protected static string $resource = PaymentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('cancel')
                ->label('إلغاء الدفعة')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading('إلغاء الدفعة')
                ->modalDescription('هل أنت متأكد من إلغاء هذه الدفعة؟')
                ->visible(fn (): bool => $this->record->status === PaymentStatus::Completed)
                ->action(function (): void {
                    app(PaymentService::class)->cancel($this->record);

                    Notification::make()
                        ->title('تم إلغاء الدفعة')
                        ->success()
                        ->send();

                    $this->refreshFormData(['status']);
                }),
        ];
    }
}
