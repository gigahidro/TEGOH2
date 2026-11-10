<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class UpdateUserLastActivity
{
    /**
     * Catat aktivitas pengguna untuk status online & last seen secara real-time.
     */
    public function handle(Request $request, Closure $next)
    {
        if (Auth::check()) {
            $user = Auth::user();
            $now = now();

            // Simpan status online di Cache selama 3 menit
            Cache::put('user-online-' . $user->id, true, now()->addMinutes(3));

            // Throttle pembaruan ke database (setiap 60 detik) untuk efisiensi performa server
            if (!$user->last_seen_at || $now->diffInSeconds($user->last_seen_at) >= 60) {
                User::where('id', $user->id)->update(['last_seen_at' => $now]);
                $user->last_seen_at = $now;
            }
        }

        return $next($request);
    }
}
