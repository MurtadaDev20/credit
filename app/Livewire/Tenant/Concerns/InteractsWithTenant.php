<?php

namespace App\Livewire\Tenant\Concerns;

use App\Models\Tenant;
use App\Support\TenantManager;

trait InteractsWithTenant
{
    public Tenant $tenant;

    public function mountTenant(Tenant $tenant): void
    {
        $this->tenant = $tenant;
        app(TenantManager::class)->set($tenant);
    }

    protected function tenantRoute(string $name, array $parameters = []): string
    {
        return route($name, array_merge(['tenant' => $this->tenant->slug], $parameters));
    }
}
