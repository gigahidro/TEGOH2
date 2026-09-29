<?php

namespace App\Http\Controllers;

use App\Actions\Avatars\DeleteAvatarAction;
use App\Actions\Avatars\UpdateAvatarAction;
use App\Http\Requests\ProfileUpdateRequest;
use App\Http\Requests\UpdateAvatarRequest;
use App\Models\CoverageDistrict;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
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
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        // Hapus file avatar sebelum record user dihapus
        $deleteAvatar->execute($user);

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
