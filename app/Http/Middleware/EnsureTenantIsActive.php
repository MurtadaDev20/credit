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
            abort_if($request->is('api/*'), 403, app(SettingService::class)->tenantSuspendedMessage());

            auth()->logout();

            return redirect()->route($loginRoute, ['tenant' => $tenant->slug])
                ->with('error', app(SettingService::class)->tenantSuspendedMessage());
        }

        $subscription = $tenant?->subscription;

        if ($tenant && $subscription && ! $subscription->isValid()) {
            abort_if($request->is('api/*'), 403, app(SettingService::class)->subscriptionExpiredMessage());

            auth()->logout();

            return redirect()->route($loginRoute, ['tenant' => $tenant->slug])
                ->with('error', app(SettingService::class)->subscriptionExpiredMessage());
        }

        return $next($request);
    }
}
