<?php

namespace App\Http\Middleware;

use App\Support\PortalContext;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        $avatarFullUrl = $user ? $user->avatar_full_url : null;

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? array_merge($user->toArray(), [
                    'avatar_full_url' => $avatarFullUrl,
                ]) : null,
            ],
            'unread_notifications_count' => $user ? $user->unreadNotifications()->count() : 0,
            'maintenance_notice' => config('app.maintenance_notice'),
            'portal' => PortalContext::toInertiaProps($request),
            'flash' => [
                'status' => session('status'),
            ],
        ];
    }
}
