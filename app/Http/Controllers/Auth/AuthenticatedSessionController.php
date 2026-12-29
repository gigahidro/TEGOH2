<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\FirebaseTokenVerifier;
use App\Support\PortalContext;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use Throwable;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(Request $request): Response
    {
        $lockedRole = PortalContext::lockedRole($request);
        $role = $lockedRole ?? strtoupper($request->query('role', ''));

        return Inertia::render('Auth/Login', [
            'canResetPassword' => Route::has('password.request'),
            'status' => session('status'),
            'initialRole' => in_array($role, ['STUDENT', 'TUTOR']) ? $role : 'STUDENT',
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        if ($request->user()->role === 'ADMIN') {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw \Illuminate\Validation\ValidationException::withMessages([
                'email' => 'Akun Administrator tidak dapat login di portal web ini.',
            ]);
        }

        $request->session()->regenerate();

        if (!$request->user()->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Handle Firebase Email/Password authentication and sync email verification status.
     */
    public function loginWithFirebaseEmail(Request $request, FirebaseTokenVerifier $verifier): RedirectResponse
    {
        $validated = $request->validate([
            'id_token' => ['required', 'string'],
            'role' => ['nullable', 'string', 'in:STUDENT,TUTOR'],
            'remember' => ['nullable', 'boolean'],
        ]);

        try {
            $claims = $verifier->verify($validated['id_token'], false);
        } catch (\Throwable $e) {
            return back()->withErrors([
                'email' => 'Sesi autentikasi Firebase tidak valid. Silakan coba lagi.',
            ])->onlyInput('email');
        }

        $user = \App\Models\User::whereRaw('LOWER(email) = ?', [strtolower($claims['email'])])->first();

        if (!$user) {
            return back()->withErrors([
                'email' => 'Email atau kata sandi tidak ditemukan di TEGOH. Silakan periksa kembali atau daftar.',
            ])->onlyInput('email');
        }

        if ($user->role === 'ADMIN') {
            return back()->withErrors([
                'email' => 'Akun Admin tidak dapat masuk melalui portal Murid/Tentor.',
            ])->onlyInput('email');
        }

        $requestedRole = PortalContext::lockedRole($request) ?? strtoupper((string) ($validated['role'] ?? ''));
        if (in_array($requestedRole, ['STUDENT', 'TUTOR'], true) && $user->role !== $requestedRole) {
            return back()->withErrors([
                'email' => PortalContext::roleMismatchMessage($user->role, $requestedRole),
            ])->onlyInput('email');
        }

        if ($user->status !== 'ACTIVE') {
            return back()->withErrors([
                'email' => 'Akun Anda sedang ditangguhkan atau tidak aktif. Hubungi admin.',
            ])->onlyInput('email');
        }

        if (($claims['email_verified'] ?? false) && !$user->hasVerifiedEmail()) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        Auth::login($user, (bool) ($validated['remember'] ?? false));
        $request->session()->regenerate();

        if (!$user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Masuk atau daftar otomatis (Murid) menggunakan Firebase Google Auth.
     */
    public function loginWithGoogle(Request $request, FirebaseTokenVerifier $verifier): RedirectResponse
    {
        $request->validate([
            'id_token' => ['required', 'string'],
            'google_id_token' => ['nullable', 'string'],
            'role' => ['nullable', 'string', 'in:STUDENT,TUTOR'],
        ]);

        try {
            $claims = $verifier->verifyGoogleSignIn($request->input('id_token'), $request->input('google_id_token'));
        } catch (Throwable $e) {
            throw ValidationException::withMessages([
                'email' => $e->getMessage(),
            ]);
        }

        $requestedRole = PortalContext::lockedRole($request) ?? strtoupper((string) $request->input('role', 'STUDENT'));
        if (!in_array($requestedRole, ['STUDENT', 'TUTOR'])) {
            $requestedRole = 'STUDENT';
        }

        $user = User::where('google_id', $claims['uid'])
            ->orWhere('email', $claims['email'])
            ->first();

        if ($user) {
            if ($user->role === 'ADMIN') {
                throw ValidationException::withMessages([
                    'email' => 'Akun Administrator tidak dapat login di portal web ini.',
                ]);
            }

            if (in_array($user->status, ['BANNED', 'SUSPENDED'])) {
                $statusLabel = $user->status === 'BANNED' ? 'diblokir permanen (BANNED)' : 'dinonaktifkan sementara (SUSPENDED)';
                throw ValidationException::withMessages([
                    'email' => "Akun Anda telah {$statusLabel}. Silakan hubungi tim Administrator TEGOH.",
                ]);
            }

            if ($user->role !== $requestedRole) {
                throw ValidationException::withMessages([
                    'email' => PortalContext::roleMismatchMessage($user->role, $requestedRole),
                ]);
            }

            $updates = [];
            if (!$user->google_id) {
                $updates['google_id'] = $claims['uid'];
            }
            if (!$user->email_verified_at) {
                $updates['email_verified_at'] = now();
            }
            if (!$user->avatar_url && $claims['picture']) {
                $updates['avatar_url'] = $claims['picture'];
            }
            if (!empty($updates)) {
                $user->forceFill($updates)->save();
            }
        } else {
            if ($requestedRole === 'TUTOR') {
                throw ValidationException::withMessages([
                    'email' => 'Akun Google ini belum terdaftar sebagai Tentor. Silakan lengkapi pendaftaran Tentor (termasuk unggah CV) terlebih dahulu.',
                ]);
            }

            $user = User::create([
                'id' => (string) Str::uuid(),
                'name' => $claims['name'],
                'email' => $claims['email'],
                'google_id' => $claims['uid'],
                'avatar_url' => $claims['picture'],
                'password' => null,
                'role' => 'STUDENT',
                'status' => 'ACTIVE',
                'email_verified_at' => now(),
            ]);

            event(new Registered($user));
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        if (!$request->user()->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): HttpResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        $labUrl = rtrim((string) config('services.learning_lab.url', ''), '/');
        $labSecret = (string) config('services.learning_lab.sso_secret', '');
        $syncInTests = (bool) config('services.learning_lab.sync_logout_in_tests', false);

        if ($labUrl !== '' && $labSecret !== '' && (!app()->environment('testing') || $syncInTests)) {
            $returnUrl = $request->getSchemeAndHttpHost() . '/';
            $targetUrl = $labUrl . '/logout?next=' . urlencode($returnUrl);

            if ($request->header('X-Inertia')) {
                return Inertia::location($targetUrl);
            }

            return redirect()->away($targetUrl);
        }

        return redirect('/');
    }
}
