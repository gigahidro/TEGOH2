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
     * Dithrottle melalui session (maksimum 1x per 60 detik) agar navigasi antar halaman tidak terbebani query database.
     */
    public function handle(Request $request, Closure $next)
    {
        if (Auth::check()) {
            $lastPing = $request->session()->get('user_activity_last_ping');
            $now = now();

            // Hanya update jika belum pernah dicatat dalam session ini atau sudah berlalu >= 60 detik
            if (!$lastPing || $now->diffInSeconds($lastPing) >= 60) {
                $request->session()->put('user_activity_last_ping', $now);
                $user = Auth::user();

                // Simpan status online di Cache selama 3 menit
                Cache::put('user-online-' . $user->id, true, now()->addMinutes(3));

                // Perbarui waktu terakhir aktif di DB
                if (!$user->last_seen_at || $now->diffInSeconds($user->last_seen_at) >= 60) {
                    User::where('id', $user->id)->update(['last_seen_at' => $now]);
                    $user->last_seen_at = $now;
                }
            }
        }

        return $next($request);
    }
}
