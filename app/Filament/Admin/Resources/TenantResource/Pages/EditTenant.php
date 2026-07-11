<?php

namespace App\Filament\Admin\Resources\TenantResource\Pages;

use App\Enums\TenantStatus;
use App\Filament\Admin\Resources\TenantResource;
use App\Models\Tenant;
use App\Services\TenantService;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditTenant extends EditRecord
{
    protected static string $resource = TenantResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make()
                ->label('عرض'),

            Actions\Action::make('suspend')
                ->label('إيقاف')
                ->icon('heroicon-o-pause-circle')
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading('إيقاف السوق')
                ->visible(fn (Tenant $record): bool => $record->status === TenantStatus::Active)
                ->action(fn (Tenant $record) => app(TenantService::class)->suspend($record)),

            Actions\Action::make('activate')
                ->label('تفعيل')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('تفعيل السوق')
                ->visible(fn (Tenant $record): bool => $record->status !== TenantStatus::Active)
                ->action(fn (Tenant $record) => app(TenantService::class)->activate($record)),

            Actions\DeleteAction::make()
                ->label('حذف'),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $this->record->load(['marketOwner', 'subscription']);

        $owner = $this->record->marketOwner;
        if ($owner) {
            $data['owner_is_active'] = $owner->is_active;
            $data['owner_must_change_password'] = $owner->must_change_password;
        }

        $subscription = $this->record->subscription;
        if ($subscription) {
            $data['subscription_plan_id'] = $subscription->plan_id;
            $data['subscription_status'] = $subscription->status->value;
            $data['subscription_billing_cycle'] = $subscription->billing_cycle->value;
            $data['subscription_starts_at'] = $subscription->starts_at;
            $data['subscription_ends_at'] = $subscription->ends_at;
        }

        $data['max_customers_override'] = $this->record->settings['max_customers_override'] ?? null;

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        unset(
            $data['owner_password'],
            $data['owner_must_change_password'],
            $data['owner_is_active'],
            $data['subscription_plan_id'],
            $data['subscription_status'],
            $data['subscription_billing_cycle'],
            $data['subscription_starts_at'],
            $data['subscription_ends_at'],
            $data['max_customers_override'],
            $data['customers_usage'],
        );

        return $data;
    }

    protected function afterSave(): void
    {
        $data = $this->form->getState();
        $service = app(TenantService::class);

        $service->syncMarketOwnerFromAdmin($this->record, $data);
        $service->syncSubscriptionFromAdmin($this->record, $data);

        $settings = $this->record->settings ?? [];
        $override = $data['max_customers_override'] ?? null;

        if ($override === null || $override === '') {
            unset($settings['max_customers_override']);
        } else {
            $settings['max_customers_override'] = (int) $override;
        }

        $this->record->update(['settings' => $settings]);
    }
}
