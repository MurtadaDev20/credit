<?php

namespace App\Http\Middleware;

use App\Support\TenantManager;
use App\Services\SettingService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantIsActive
{
    public function __construct(protected TenantManager $tenantManager) {}

    public function handle(Request $request, Closure $next): Response
    {
        $tenant = $this->tenantManager->get();
        $isPortal = $request->is('portal/*');
        $loginRoute = $isPortal ? 'portal.global.login' : 'market.login';

        if ($tenant && ! $tenant->isActive()) {
            auth()->logout();

            return redirect()->route($loginRoute, ['tenant' => $tenant->slug])
                ->with('error', app(SettingService::class)->tenantSuspendedMessage());
        }

        $subscription = $tenant?->subscription;

        if ($tenant && $subscription && ! $subscription->isValid()) {
            auth()->logout();

            return redirect()->route($loginRoute, ['tenant' => $tenant->slug])
                ->with('error', app(SettingService::class)->subscriptionExpiredMessage());
        }

        return $next($request);
    }
}
