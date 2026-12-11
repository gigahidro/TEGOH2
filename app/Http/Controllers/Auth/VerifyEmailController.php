<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;

class VerifyEmailController extends Controller
{
    /**
     * Mark the authenticated user's email address as verified.
     */
    public function __invoke(EmailVerificationRequest $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(route('dashboard', absolute: false).'?verified=1');
        }

        if ($request->user()->markEmailAsVerified()) {
            event(new Verified($request->user()));
        }

        return redirect()->intended(route('dashboard', absolute: false).'?verified=1');
    }

    /**
     * Mark email as verified using a verified Firebase ID token.
     */
    public function verifyFirebase(\Illuminate\Http\Request $request, \App\Services\FirebaseTokenVerifier $verifier): RedirectResponse
    {
        $validated = $request->validate([
            'id_token' => ['required', 'string'],
        ]);

        $user = $request->user();
        if ($user->hasVerifiedEmail()) {
            return redirect()->intended(route('dashboard', absolute: false).'?verified=1');
        }

        try {
            $claims = $verifier->verify($validated['id_token'], true);
        } catch (\Throwable $e) {
            return back()->withErrors([
                'firebase' => $e->getMessage() ?: 'Email belum terverifikasi. Silakan klik tautan verifikasi di email Anda lalu coba lagi.',
            ]);
        }

        if (strtolower($claims['email']) !== strtolower($user->email)) {
            return back()->withErrors([
                'firebase' => 'Alamat email verifikasi tidak sesuai dengan akun yang sedang masuk.',
            ]);
        }

        if ($user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        return redirect()->intended(route('dashboard', absolute: false).'?verified=1');
    }
}
