<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Support\TenantManager;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IdentifyTenant
{
    public function __construct(protected TenantManager $tenantManager) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($tenant = $request->route('tenant')) {
            $this->tenantManager->set($tenant instanceof Tenant ? $tenant : Tenant::query()->where('slug', $tenant)->firstOrFail());
        } elseif ($tenant = Filament::getTenant()) {
            $this->tenantManager->set($tenant);
        } else {
            $this->tenantManager->resolveFromUser();
        }

        return $next($request);
    }
}
