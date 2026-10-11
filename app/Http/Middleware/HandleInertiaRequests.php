<?php

namespace App\Http\Middleware;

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

        $avatarFullUrl = null;
        if ($user && $user->avatar_url) {
            $avatarFullUrl = asset('storage/' . $user->avatar_url) . '?v=' . ($user->updated_at ? $user->updated_at->timestamp : time());
        }

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? array_merge($user->toArray(), [
                    'avatar_full_url' => $avatarFullUrl,
                ]) : null,
            ],
            'unread_notifications_count' => $user ? $user->unreadNotifications()->count() : 0,
            'flash' => [
                'status' => session('status'),
            ],
        ];
    }
}
