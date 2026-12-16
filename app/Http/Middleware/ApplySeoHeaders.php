<?php

namespace App\Http\Middleware;

use App\Support\PortalContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApplySeoHeaders
{
    /**
     * Allow Google indexing only on the 3 canonical landing pages (/, murid./, tentor./).
     * Mark auth, dashboard, API, and non-canonical hosts with X-Robots-Tag: noindex, nofollow.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $host = strtolower((string) $request->getHost());
        $baseDomain = strtolower((string) config('app.base_domain', 'tegoh.id'));
        $studentSub = strtolower((string) config('app.student_subdomain', 'murid'));
        $tutorSub = strtolower((string) config('app.tutor_subdomain', 'tentor'));

        $allowedHosts = [
            $baseDomain,
            "{$studentSub}.{$baseDomain}",
            "{$tutorSub}.{$baseDomain}",
        ];

        $isLandingPage = $request->isMethod('GET')
            && $request->is('/')
            && in_array($host, $allowedHosts, true);

        if (!$isLandingPage) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        } else {
            $response->headers->set('X-Robots-Tag', 'index, follow');
        }

        return $response;
    }
}
