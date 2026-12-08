<?php

namespace App\Http\Middleware;

use App\Support\PortalContext;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class EnsurePortalContext
{
    /**
     * Redirect gateway-domain portal requests to the proper subdomain and keep
     * authenticated users inside their role's portal when accessing locked subdomains.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $portal = PortalContext::resolve($request);

        // 1. On the Brand Hub (tegoh.id / www.tegoh.id), keep / and system endpoints,
        //    and route portal/auth paths to murid.tegoh.id or tentor.tegoh.id.
        if ($portal === PortalContext::GATEWAY) {
            if ($this->shouldStayOnGateway($request)) {
                return $next($request);
            }

            $targetPortal = $this->resolveTargetPortalFromGatewayRequest($request);
            $pathWithQuery = $request->getRequestUri();

            return $this->redirectCrossDomain($request, PortalContext::portalUrl($targetPortal, $pathWithQuery, $request));
        }

        // 2. On locked subdomains (murid.* or tentor.*), redirect wrong-role authenticated users
        //    to their dedicated portal (allow logout so users can cleanly switch accounts).
        $lockedRole = PortalContext::lockedRole($request);
        $user = $request->user();

        if ($lockedRole && $user && in_array($user->role, ['STUDENT', 'TUTOR'], true) && $user->role !== $lockedRole) {
            if ($request->is('logout')) {
                return $next($request);
            }

            $targetPortal = PortalContext::portalForRole($user->role);

            if ($request->expectsJson() && !$request->header('X-Inertia')) {
                abort(403, 'Akses ditolak. Akun Anda tidak sesuai dengan portal subdomain ini.');
            }

            return $this->redirectCrossDomain($request, PortalContext::portalUrl($targetPortal, '/dashboard', $request));
        }

        return $next($request);
    }

    private function shouldStayOnGateway(Request $request): bool
    {
        if ($request->is('/')) {
            return true;
        }

        return $request->is(
            'up',
            'api/*',
            'webhooks/*',
            'download/*',
            'admin',
            'admin/*',
            'storage/*',
            'build/*',
            'images/*'
        );
    }

    private function resolveTargetPortalFromGatewayRequest(Request $request): string
    {
        $user = $request->user();
        if ($user && in_array($user->role, ['STUDENT', 'TUTOR'], true)) {
            return PortalContext::portalForRole($user->role);
        }

        $queryRole = strtoupper((string) ($request->query('role') ?? $request->input('role', '')));
        if ($queryRole === 'TUTOR') {
            return PortalContext::TUTOR;
        }

        if ($request->is('tutor/schedule*', 'tutor/payouts*', 'tutor/settings*')) {
            return PortalContext::TUTOR;
        }

        return PortalContext::STUDENT;
    }

    private function redirectCrossDomain(Request $request, string $targetUrl): Response
    {
        if ($request->header('X-Inertia')) {
            return Inertia::location($targetUrl);
        }

        return redirect()->away($targetUrl);
    }
}
