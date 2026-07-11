<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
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

        if (! $user || ! $user->isMarketOwner() || $user->tenant_id !== $tenant->id) {
            abort(403, 'غير مصرح لك بالوصول إلى هذا السوق.');
        }

        return $next($request);
    }
}
