<?php

namespace App\Http\Requests\Auth;

use App\Support\PortalContext;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'role' => ['nullable', 'string', 'in:STUDENT,TUTOR'],
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        if (! Auth::attempt($this->only('email', 'password'), $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        $user = Auth::user();
        if ($user && in_array($user->status, ['BANNED', 'SUSPENDED'])) {
            Auth::logout();
            $statusLabel = $user->status === 'BANNED' ? 'diblokir permanen (BANNED)' : 'dinonaktifkan sementara (SUSPENDED)';
            throw ValidationException::withMessages([
                'email' => "Akun Anda telah {$statusLabel}. Silakan hubungi tim Administrator TEGOH.",
            ]);
        }

        $requestedRole = PortalContext::lockedRole($this) ?? strtoupper((string) $this->input('role', ''));
        if (in_array($requestedRole, ['STUDENT', 'TUTOR'])) {
            if ($user->role !== $requestedRole) {
                Auth::logout();
                $currentRoleLabel = $user->role === 'TUTOR' ? 'Tentor' : 'Murid';
                $targetRoleLabel = $requestedRole === 'TUTOR' ? 'Tentor' : 'Murid';
                $suggestedPortal = $user->role === 'TUTOR' ? 'Portal Tentor' : 'Portal Murid';

                throw ValidationException::withMessages([
                    'email' => "Akun ini terdaftar sebagai {$currentRoleLabel}, bukan {$targetRoleLabel}. Silakan beralih ke tab {$suggestedPortal} untuk masuk.",
                ]);
            }
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }
}
