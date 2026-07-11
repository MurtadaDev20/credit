<?php

namespace App\Filament\Admin\Resources\TenantResource\Pages;

use App\Enums\BillingCycle;
use App\Enums\TenantStatus;
use App\Filament\Admin\Resources\TenantResource;
use App\Models\Plan;
use App\Services\TenantService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateTenant extends CreateRecord
{
    protected static string $resource = TenantResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function handleRecordCreation(array $data): Model
    {
        $service = app(TenantService::class);

        $plan = filled($data['plan_id'] ?? null)
            ? Plan::query()->find($data['plan_id'])
            : null;

        $tenantData = [
            'name' => $data['name'],
            'owner_name' => $data['owner_name'] ?? null,
            'slug' => $data['slug'] ?? null,
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'],
            'address' => $data['address'] ?? null,
            'notification_days_before_expiry' => $data['notification_days_before_expiry'] ?? 7,
            'status' => isset($data['status'])
                ? TenantStatus::from($data['status'])
                : TenantStatus::Active,
            'billing_cycle' => isset($data['billing_cycle'])
                ? BillingCycle::from($data['billing_cycle'])
                : BillingCycle::Monthly,
        ];

        $ownerData = [
            'name' => $data['owner_name'] ?? $data['name'],
            'phone' => $data['phone'],
            'password' => $data['owner_password'],
            'must_change_password' => true,
        ];

        $tenant = $service->create($tenantData, $plan, $ownerData);

        if (filled($data['logo'] ?? null)) {
            $tenant->update(['logo' => $data['logo']]);
        }

        return $tenant->fresh(['subscription.plan']);
    }
}
