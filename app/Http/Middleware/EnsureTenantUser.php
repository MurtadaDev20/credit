<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Services\MarketOwnerAuthService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = $request->route('tenant');

        if (! $tenant instanceof Tenant) {
            $tenant = Tenant::query()->where('slug', $tenant)->firstOrFail();
        }

        $user = $request->user();

        // The API has no screens for employees and some of its actions have no finer check, so it stays with the owner.
        $allowed = $request->is('api/*') ? $user?->isMarketOwner() : $user?->isMarketStaff();

        if (! $allowed || $user->tenant_id !== $tenant->id) {
            abort(403, 'غير مصرح لك بالوصول إلى هذا السوق.');
        }

        if ($user->isEmployee() && ! $user->is_active) {
            auth()->logout();

            return redirect()->route('market.login')->with('error', MarketOwnerAuthService::EMPLOYEE_STOPPED);
        }

        return $next($request);
    }
}
