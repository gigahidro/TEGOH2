<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RejectAdminFromWebMiddleware
{
    /**
     * Handle an incoming request.
     *
     * Web portal ini secara eksklusif diperuntukkan bagi Murid (STUDENT) dan Tentor (TUTOR).
     * Jika sesi web terdeteksi milik akun ADMIN, sesi web langsung diputus (logout)
     * sehingga akun admin otomatis tidak berstatus login di web.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::guard('web')->check() && Auth::guard('web')->user()?->role === 'ADMIN') {
            Auth::guard('web')->logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }
            $request->setUserResolver(fn () => null);

            // Jika admin mencoba membuka halaman yang memerlukan login, langsung redirect ke /login
            if ($request->is('dashboard*') || $request->is('tutor*') || $request->is('booking*') || $request->is('profile*')) {
                return redirect()->guest(route('login'));
            }
        }

        return $next($request);
    }
}
