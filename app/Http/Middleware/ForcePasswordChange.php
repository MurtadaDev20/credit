<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ForcePasswordChange
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->mustChangePassword()) {
            $tenant = $request->route('tenant');
            $slug = is_object($tenant) ? $tenant->slug : $tenant;

            if ($user->isCustomer()) {
                if (! $request->routeIs('portal.password') && ! $request->routeIs('portal.logout')) {
                    return redirect()->route('portal.password', ['tenant' => $slug]);
                }
            } else {
                if (! $request->routeIs('tenant.password') && ! $request->routeIs('tenant.logout')) {
                    return redirect()->route('tenant.password', ['tenant' => $slug]);
                }
            }
        }

        return $next($request);
    }
}
