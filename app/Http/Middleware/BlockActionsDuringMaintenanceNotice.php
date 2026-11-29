<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BlockActionsDuringMaintenanceNotice
{
    /**
     * Block mutating web requests (such as login, registration, and bookings)
     * while the maintenance notice overlay is active.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (
            config('app.maintenance_notice.enabled')
            && ! $request->isMethodSafe()
            && ! $request->routeIs('logout', 'user.ping')
            && ! $request->is('api/*', 'webhooks/*')
        ) {
            $message = (string) config(
                'app.maintenance_notice.message',
                'Sistem sedang dalam pemeliharaan sementara.'
            );

            if ($request->expectsJson() && ! $request->header('X-Inertia')) {
                return response()->json(['message' => $message], 503);
            }

            abort(503, $message);
        }

        return $next($request);
    }
}
