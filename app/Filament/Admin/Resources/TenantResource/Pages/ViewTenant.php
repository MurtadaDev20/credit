<?php

namespace App\Filament\Admin\Resources\TenantResource\Pages;

use App\Enums\TenantStatus;
use App\Filament\Admin\Resources\TenantResource;
use App\Models\Tenant;
use App\Services\TenantService;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewTenant extends ViewRecord
{
    protected static string $resource = TenantResource::class;

    public function hasCombinedRelationManagerTabsWithContent(): bool
    {
        return true;
    }

    public function getContentTabLabel(): ?string
    {
        return 'بيانات السوق';
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make()
                ->label('تعديل'),

            Actions\Action::make('suspend')
                ->label('إيقاف')
                ->icon('heroicon-o-pause-circle')
                ->color('warning')
                ->requiresConfirmation()
                ->visible(fn (Tenant $record): bool => $record->status === TenantStatus::Active)
                ->action(fn (Tenant $record) => app(TenantService::class)->suspend($record)),

            Actions\Action::make('activate')
                ->label('تفعيل')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn (Tenant $record): bool => $record->status !== TenantStatus::Active)
                ->action(fn (Tenant $record) => app(TenantService::class)->activate($record)),

            Actions\DeleteAction::make()
                ->label('حذف'),
        ];
    }
}
