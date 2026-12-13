<?php

namespace App\Http\Controllers;

use App\Actions\Avatars\DeleteAvatarAction;
use App\Actions\Avatars\UpdateAvatarAction;
use App\Http\Requests\ProfileUpdateRequest;
use App\Http\Requests\UpdateAvatarRequest;
use App\Models\Booking;
use App\Models\CoverageDistrict;
use App\Models\TutorProfile;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Tampilkan Hub Profil Siswa / Tentor (sesuai Figma profil siswa / profil tentor).
     */
    public function show(Request $request): Response
    {
        $user = $request->user();

        $stats = [
            'completed_sessions' => 0,
            'total_hours' => 0,
            'secondary_stat' => '',
            'secondary_label' => '',
        ];

        $tutorProfile = null;
        $recentBookings = [];

        if ($user->role === 'TUTOR') {
            $tutorProfile = TutorProfile::with('coverageDistricts')->where('user_id', $user->id)->first();
            if ($tutorProfile) {
                $completedSessions = Booking::where('tutor_id', $tutorProfile->id)
                    ->where('status', 'COMPLETED')
                    ->count();

                $totalHours = Booking::where('tutor_id', $tutorProfile->id)
                    ->where('status', 'COMPLETED')
                    ->sum('total_hours');

                $stats = [
                    'completed_sessions' => $completedSessions,
                    'total_hours' => (float) $totalHours,
                    'secondary_stat' => 'Rp ' . number_format($tutorProfile->wallet_balance ?? 0, 0, ',', '.'),
                    'secondary_label' => 'Saldo Dompet',
                    'rating_avg' => (float) ($tutorProfile->rating_avg ?? 5.0),
                    'total_reviews' => (int) ($tutorProfile->total_reviews ?? 0),
                    'verification_status' => $tutorProfile->verification_status,
                ];

                $recentBookings = Booking::with('student')
                    ->where('tutor_id', $tutorProfile->id)
                    ->orderBy('scheduled_date', 'desc')
                    ->orderBy('start_time', 'desc')
                    ->limit(3)
                    ->get();
            }
        } else {
            $user->load('district');

            $completedSessions = Booking::where('student_id', $user->id)
                ->where('status', 'COMPLETED')
                ->count();

            $totalHours = Booking::where('student_id', $user->id)
                ->where('status', 'COMPLETED')
                ->sum('total_hours');

            $totalSpent = Booking::where('student_id', $user->id)
                ->whereIn('status', ['PAID', 'CHECKED_IN', 'CONFIRMED', 'COMPLETED'])
                ->sum('total_amount');

            $stats = [
                'completed_sessions' => $completedSessions,
                'total_hours' => (float) $totalHours,
                'secondary_stat' => 'Rp ' . number_format($totalSpent, 0, ',', '.'),
                'secondary_label' => 'Total Investasi Belajar',
            ];

            $recentBookings = Booking::with(['tutor.user'])
                ->where('student_id', $user->id)
                ->orderBy('scheduled_date', 'desc')
                ->orderBy('start_time', 'desc')
                ->limit(3)
                ->get()
                ->map(function ($b) {
                    if ($b->tutor && $b->tutor->user) {
                        $b->tutor_avatar_full_url = $b->tutor->user->avatar_url ? asset('storage/' . $b->tutor->user->avatar_url) : null;
                    }
                    return $b;
                });
        }

        return Inertia::render('Profile/Show', [
            'user' => $user,
            'tutorProfile' => $tutorProfile,
            'stats' => $stats,
            'recentBookings' => $recentBookings,
            'status' => session('status'),
        ]);
    }

    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): Response
    {
        $districts = CoverageDistrict::where('is_active', true)
            ->orderBy('city')
            ->orderBy('district_name')
            ->get(['id', 'city', 'district_name']);

        return Inertia::render('Profile/Edit', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => session('status'),
            'districts' => $districts,
            'hasPassword' => !is_null($request->user()->password),
            'isGoogleLinked' => !is_null($request->user()->google_id),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')
            ->with('status', 'Informasi profil dan domisili berhasil diperbarui!');
    }

    /**
     * Upload or update user's avatar.
     */
    public function updateAvatar(
        UpdateAvatarRequest $request,
        UpdateAvatarAction $action
    ): RedirectResponse {
        $action->execute($request->user(), $request->file('avatar'));

        return Redirect::route('profile.edit')
            ->with('status', 'Foto profil berhasil diperbarui!');
    }

    /**
     * Delete user's avatar.
     */
    public function deleteAvatar(
        Request $request,
        DeleteAvatarAction $action
    ): RedirectResponse {
        $action->execute($request->user());

        return Redirect::route('profile.edit')
            ->with('status', 'Foto profil berhasil dihapus.');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(
        Request $request,
        DeleteAvatarAction $deleteAvatar
    ): RedirectResponse {
        $user = $request->user();

        if (!is_null($user->password)) {
            $request->validate([
                'password' => ['required', 'current_password'],
            ]);
        } else {
            $request->validate([
                'confirm_email' => ['required', 'email'],
            ], [
                'confirm_email.required' => 'Masukkan alamat email akun Anda untuk mengonfirmasi penghapusan.',
                'confirm_email.email' => 'Format alamat email tidak valid.',
            ]);

            if (strcasecmp(trim((string) $request->input('confirm_email')), (string) $user->email) !== 0) {
                throw ValidationException::withMessages([
                    'confirm_email' => 'Alamat email konfirmasi tidak cocok dengan email akun Anda.',
                ]);
            }
        }

        // Hapus file avatar sebelum record user dihapus
        $deleteAvatar->execute($user);

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
