<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCustomerUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = $request->route('tenant');
        if (! $tenant instanceof Tenant) {
            $tenant = Tenant::query()->where('slug', $tenant)->firstOrFail();
        }

        $user = $request->user();

        if (! $user || ! $user->isCustomer() || $user->tenant_id !== $tenant->id) {
            abort(403, 'غير مصرح.');
        }

        return $next($request);
    }
}
