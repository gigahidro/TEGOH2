<?php

namespace App\Http\Middleware;

use App\Support\PortalContext;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class EnsurePortalRole
{
    /**
     * Restrict portal routes strictly to the expected role and matching locked subdomain.
     */
    public function handle(Request $request, Closure $next, string $requiredRole): Response
    {
        $requiredRole = strtoupper($requiredRole);
        $user = $request->user();
        $lockedRole = PortalContext::lockedRole($request);

        if ($lockedRole && $lockedRole !== $requiredRole) {
            if ($request->expectsJson() && !$request->header('X-Inertia')) {
                abort(403, 'Rute ini tidak tersedia pada portal subdomain ini.');
            }

            abort(403, 'Rute ini tidak tersedia pada portal subdomain ini.');
        }

        if ($user && $user->role !== $requiredRole) {
            if ($request->expectsJson() && !$request->header('X-Inertia')) {
                abort(403, 'Anda tidak memiliki izin mengakses halaman portal ini.');
            }

            if ($lockedRole) {
                $targetUrl = PortalContext::portalUrl(PortalContext::portalForRole($user->role), '/dashboard', $request);
                return $request->header('X-Inertia')
                    ? Inertia::location($targetUrl)
                    : redirect()->away($targetUrl);
            }

            abort(403, 'Anda tidak memiliki izin mengakses halaman portal ini.');
        }

        return $next($request);
    }
}
