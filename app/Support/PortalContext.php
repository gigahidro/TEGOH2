<?php

namespace App\Support;

use Illuminate\Http\Request;

class PortalContext
{
    public const GATEWAY = 'gateway';
    public const STUDENT = 'student';
    public const TUTOR = 'tutor';
    public const UNIFIED = 'unified';

    /**
     * Resolve portal context from the active request host (and local preview query when on localhost/127.0.0.1).
     */
    public static function resolve(?Request $request = null): string
    {
        $request ??= request();
        $host = strtolower((string) $request->getHost());

        $baseDomain = strtolower((string) config('app.base_domain', 'tegoh.id'));
        $studentSub = strtolower((string) config('app.student_subdomain', 'murid'));
        $tutorSub = strtolower((string) config('app.tutor_subdomain', 'tentor'));

        if ($host === "{$studentSub}.{$baseDomain}" || str_starts_with($host, "{$studentSub}.")) {
            return self::STUDENT;
        }

        if ($host === "{$tutorSub}.{$baseDomain}" || str_starts_with($host, "{$tutorSub}.")) {
            return self::TUTOR;
        }

        if ($host === $baseDomain || $host === "www.{$baseDomain}") {
            return self::GATEWAY;
        }

        // Local single-host convenience preview (?portal=gateway|student|tutor) on localhost / 127.0.0.1
        if (in_array($host, ['localhost', '127.0.0.1'], true)) {
            $preview = strtolower((string) $request->query('portal', ''));
            if (in_array($preview, [self::GATEWAY, self::STUDENT, self::TUTOR], true)) {
                return $preview;
            }
        }

        return self::UNIFIED;
    }

    public static function isLocked(?Request $request = null): bool
    {
        return in_array(self::resolve($request), [self::STUDENT, self::TUTOR], true);
    }

    public static function lockedRole(?Request $request = null): ?string
    {
        return match (self::resolve($request)) {
            self::STUDENT => 'STUDENT',
            self::TUTOR => 'TUTOR',
            default => null,
        };
    }

    /**
     * Build a portal-specific URL preserving local vs production scheme/port.
     */
    public static function portalUrl(string $portal, string $path = '/', ?Request $request = null): string
    {
        $request ??= request();
        $normalizedPath = '/' . ltrim($path, '/');
        if ($normalizedPath === '//') {
            $normalizedPath = '/';
        }

        $host = strtolower((string) $request->getHost());
        $baseDomain = strtolower((string) config('app.base_domain', 'tegoh.id'));
        $studentSub = strtolower((string) config('app.student_subdomain', 'murid'));
        $tutorSub = strtolower((string) config('app.tutor_subdomain', 'tentor'));

        // Local bare host fallback (127.0.0.1 / localhost) without subdomain routing
        if (in_array($host, ['localhost', '127.0.0.1'], true)) {
            $scheme = $request->getScheme();
            $port = $request->getPort();
            $portSuffix = ($port && !in_array($port, [80, 443], true)) ? ":{$port}" : '';
            $origin = "{$scheme}://{$host}{$portSuffix}";

            if ($normalizedPath === '/' && in_array($portal, [self::GATEWAY, self::STUDENT, self::TUTOR], true)) {
                return "{$origin}/?portal={$portal}";
            }

            if (in_array($normalizedPath, ['/login', '/register'], true) && in_array($portal, [self::STUDENT, self::TUTOR], true)) {
                $role = $portal === self::TUTOR ? 'TUTOR' : 'STUDENT';
                return "{$origin}{$normalizedPath}?role={$role}";
            }

            return "{$origin}{$normalizedPath}";
        }

        // Subdomain host (production tegoh.id or *.localhost / *.tegoh.test)
        $scheme = $request->isSecure() || $host === $baseDomain || str_ends_with($host, ".{$baseDomain}")
            ? 'https'
            : $request->getScheme();

        $rootHost = $baseDomain;
        if (!str_ends_with($host, $baseDomain)) {
            $rootHost = preg_replace('/^(' . preg_quote($studentSub, '/') . '|' . preg_quote($tutorSub, '/') . '|www)\./', '', $host);
        }

        $targetHost = match ($portal) {
            self::STUDENT => "{$studentSub}.{$rootHost}",
            self::TUTOR => "{$tutorSub}.{$rootHost}",
            default => $rootHost,
        };

        $port = $request->getPort();
        $portSuffix = ($port && !in_array($port, [80, 443], true)) ? ":{$port}" : '';

        return "{$scheme}://{$targetHost}{$portSuffix}{$normalizedPath}";
    }

    public static function portalForRole(?string $role): string
    {
        return strtoupper((string) $role) === 'TUTOR' ? self::TUTOR : self::STUDENT;
    }

    public static function roleMismatchMessage(string $userRole, string $requestedRole): string
    {
        $currentRoleLabel = $userRole === 'TUTOR' ? 'Tentor' : 'Murid';
        $targetRoleLabel = $requestedRole === 'TUTOR' ? 'Tentor' : 'Murid';
        $suggestedPortal = $userRole === 'TUTOR' ? 'Portal Tentor' : 'Portal Murid';

        return "Akun ini terdaftar sebagai {$currentRoleLabel}, bukan {$targetRoleLabel}. Silakan masuk melalui {$suggestedPortal}.";
    }

    public static function toInertiaProps(?Request $request = null): array
    {
        $request ??= request();
        $current = self::resolve($request);

        return [
            'current' => $current,
            'lockedRole' => self::lockedRole($request),
            'isLocked' => self::isLocked($request),
            'baseDomain' => (string) config('app.base_domain', 'tegoh.id'),
            'urls' => [
                'main' => self::portalUrl(self::GATEWAY, '/', $request),
                'student' => self::portalUrl(self::STUDENT, '/', $request),
                'tutor' => self::portalUrl(self::TUTOR, '/', $request),
                'studentLogin' => self::portalUrl(self::STUDENT, '/login', $request),
                'studentRegister' => self::portalUrl(self::STUDENT, '/register', $request),
                'tutorLogin' => self::portalUrl(self::TUTOR, '/login', $request),
                'tutorRegister' => self::portalUrl(self::TUTOR, '/register', $request),
            ],
        ];
    }
}
