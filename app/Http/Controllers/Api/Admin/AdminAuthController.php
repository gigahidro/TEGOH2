<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\FirebaseTokenVerifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Throwable;

class AdminAuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Email atau password salah.',
            ], 401);
        }

        if ($user->role !== 'ADMIN') {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak. Akun bukan Administrator.',
            ], 403);
        }

        return $this->tokenResponse($user);
    }

    public function loginWithGoogle(Request $request, FirebaseTokenVerifier $verifier)
    {
        $request->validate([
            'id_token' => 'required|string',
        ]);

        try {
            $claims = $verifier->verify($request->input('id_token'));
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 401);
        }

        $user = User::where('google_id', $claims['uid'])
            ->orWhere('email', $claims['email'])
            ->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Akun Google ini belum terdaftar sebagai Administrator TEGOH.',
            ], 403);
        }

        if ($user->role !== 'ADMIN') {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak. Akun bukan Administrator.',
            ], 403);
        }

        if ($user->status !== 'ACTIVE') {
            return response()->json([
                'success' => false,
                'message' => 'Akun Administrator sedang tidak aktif.',
            ], 403);
        }

        $updates = [];
        if (!$user->google_id) {
            $updates['google_id'] = $claims['uid'];
        }
        if (!$user->avatar_url && $claims['picture']) {
            $updates['avatar_url'] = $claims['picture'];
        }
        if (!empty($updates)) {
            $user->update($updates);
        }

        return $this->tokenResponse($user);
    }

    private function tokenResponse(User $user)
    {
        $token = $user->createToken('admin-token')->plainTextToken;

        return response()->json([
            'success' => true,
            'data' => [
                'token' => $token,
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'phone' => $user->phone,
                    'avatar_url' => $user->avatar_full_url,
                ],
            ],
        ]);
    }

    public function me(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'phone' => $user->phone,
                'avatar_url' => $user->avatar_full_url,
            ],
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Berhasil keluar (logout).',
        ]);
    }
}
