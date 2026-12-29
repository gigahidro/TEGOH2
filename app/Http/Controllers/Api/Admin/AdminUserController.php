<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\TutorProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AdminUserController extends Controller
{
    /**
     * Tampilkan daftar seluruh pengguna (Murid, Tentor, Admin) dengan filter dan pencarian
     */
    public function index(Request $request)
    {
        $query = User::with(['district', 'tutorProfile']);
        $this->applyVerifiedUserScope($query);

        if ($request->filled('role') && $request->role !== 'ALL') {
            $query->where('role', strtoupper($request->role));
        }

        if ($request->filled('status') && $request->status !== 'ALL') {
            $query->where('status', strtoupper($request->status));
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $users = $query->latest('created_at')->paginate($request->get('per_page', 20));

        // Statistik ringkas pengguna (hanya menghitung tentor yang sudah disetujui)
        $verifiedQuery = User::query();
        $this->applyVerifiedUserScope($verifiedQuery);

        $stats = [
            'total' => (clone $verifiedQuery)->count(),
            'students' => User::where('role', 'STUDENT')->count(),
            'tutors' => (clone $verifiedQuery)->where('role', 'TUTOR')->count(),
            'admins' => User::where('role', 'ADMIN')->count(),
        ];

        return response()->json([
            'success' => true,
            'stats' => $stats,
            'data' => $users,
        ]);
    }

    /**
     * Kecualikan calon tentor yang belum disetujui (PENDING/REJECTED) dari daftar pengguna aktif.
     */
    private function applyVerifiedUserScope($query): void
    {
        $query->where(function ($q) {
            $q->where('role', '!=', 'TUTOR')
              ->orWhereHas('tutorProfile', function ($tp) {
                  $tp->where('verification_status', 'APPROVED');
              });
        });
    }

    /**
     * Buat pengguna baru dari konsol admin
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'role' => 'required|in:STUDENT,TUTOR,ADMIN',
            'password' => 'required|string|min:6',
            'status' => 'nullable|in:ACTIVE,BANNED,SUSPENDED,PENDING',
            'address' => 'nullable|string|max:255',
            'district_id' => 'nullable|exists:coverage_districts,id',
            // Field khusus murid
            'school_name' => 'nullable|string|max:255',
            'grade' => 'nullable|string|max:50',
            // Field khusus tentor
            'university' => 'nullable|string|max:255',
            'major' => 'nullable|string|max:255',
            'hourly_rate' => 'nullable|numeric|min:0',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'role' => $validated['role'],
            'password' => Hash::make($validated['password']),
            'status' => $validated['status'] ?? 'ACTIVE',
            'address' => $validated['address'] ?? null,
            'district_id' => $validated['district_id'] ?? null,
            'school_name' => $validated['school_name'] ?? null,
            'grade' => $validated['grade'] ?? null,
            'wallet_balance' => 0,
        ]);

        // Akun dibuat langsung oleh admin, jadi tidak perlu menunggu verifikasi email
        $user->markEmailAsVerified();

        if ($user->role === 'TUTOR') {
            TutorProfile::create([
                'user_id' => $user->id,
                'university' => $validated['university'] ?? 'Universitas Umum',
                'major' => $validated['major'] ?? 'Pendidikan',
                'semester' => 5,
                'hourly_rate' => $validated['hourly_rate'] ?? 50000,
                'verification_status' => 'APPROVED',
                'wallet_balance' => 0,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Pengguna baru berhasil ditambahkan.',
            'data' => $user->fresh(['district', 'tutorProfile']),
        ], 201);
    }

    /**
     * Tampilkan detail pengguna
     */
    public function show($id)
    {
        $user = User::with(['district', 'tutorProfile'])->findOrFail($id);

        $bookingsCount = $user->role === 'STUDENT'
            ? $user->studentBookings()->count()
            : ($user->tutorProfile ? $user->tutorProfile->bookings()->count() : 0);

        return response()->json([
            'success' => true,
            'data' => [
                'user' => $user,
                'bookings_count' => $bookingsCount,
            ],
        ]);
    }

    /**
     * Perbarui data pengguna
     */
    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => 'nullable|string|max:20',
            'role' => 'required|in:STUDENT,TUTOR,ADMIN',
            'password' => 'nullable|string|min:6',
            'status' => 'required|in:ACTIVE,BANNED,SUSPENDED,PENDING',
            'address' => 'nullable|string|max:255',
            'district_id' => 'nullable|exists:coverage_districts,id',
            'school_name' => 'nullable|string|max:255',
            'grade' => 'nullable|string|max:50',
            'university' => 'nullable|string|max:255',
            'major' => 'nullable|string|max:255',
            'hourly_rate' => 'nullable|numeric|min:0',
        ]);

        $updateData = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'role' => $validated['role'],
            'status' => $validated['status'],
            'address' => $validated['address'] ?? null,
            'district_id' => $validated['district_id'] ?? null,
            'school_name' => $validated['school_name'] ?? null,
            'grade' => $validated['grade'] ?? null,
        ];

        if (!empty($validated['password'])) {
            $updateData['password'] = Hash::make($validated['password']);
        }

        $user->update($updateData);

        if ($user->role === 'TUTOR') {
            if ($user->tutorProfile) {
                $user->tutorProfile->update([
                    'university' => $validated['university'] ?? $user->tutorProfile->university,
                    'major' => $validated['major'] ?? $user->tutorProfile->major,
                    'hourly_rate' => isset($validated['hourly_rate']) ? (float) $validated['hourly_rate'] : $user->tutorProfile->hourly_rate,
                ]);
            } else {
                TutorProfile::create([
                    'user_id' => $user->id,
                    'university' => $validated['university'] ?? 'Universitas Umum',
                    'major' => $validated['major'] ?? 'Pendidikan',
                    'semester' => 5,
                    'hourly_rate' => $validated['hourly_rate'] ?? 50000,
                    'verification_status' => 'APPROVED',
                    'wallet_balance' => 0,
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Data pengguna berhasil diperbarui.',
            'data' => $user->fresh(['district', 'tutorProfile']),
        ]);
    }

    /**
     * Hapus pengguna
     */
    public function destroy(Request $request, $id)
    {
        $user = User::with(['tutorProfile'])->findOrFail($id);

        // Jangan hapus akun admin yang sedang login
        if ($user->id === $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak dapat menghapus akun admin yang sedang aktif digunakan.',
            ], 403);
        }

        // Cek riwayat transaksi / sesi belajar yang membuat akun tidak boleh di-hard delete (Audit & Financial Trail)
        $hasStudentBookings = $user->studentBookings()->exists();
        $hasTutorBookings = $user->tutorProfile && $user->tutorProfile->bookings()->exists();
        $hasPayouts = $user->tutorProfile && $user->tutorProfile->payouts()->exists();
        $hasTransactions = $user->walletTransactions()->exists();

        if ($hasStudentBookings || $hasTutorBookings || $hasPayouts || $hasTransactions) {
            $reason = [];
            if ($hasStudentBookings || $hasTutorBookings) $reason[] = 'riwayat sesi belajar/booking';
            if ($hasPayouts) $reason[] = 'riwayat pencairan dana (payout)';
            if ($hasTransactions) $reason[] = 'riwayat transaksi dompet';
            $reasonStr = implode(', ', $reason);

            return response()->json([
                'success' => false,
                'message' => "Pengguna {$user->name} tidak dapat dihapus permanen karena memiliki data krusial ({$reasonStr}). Untuk menonaktifkannya dari platform, silakan ubah status pengguna menjadi BANNED atau SUSPENDED melalui menu Ubah Data.",
            ], 422);
        }

        try {
            DB::transaction(function () use ($user) {
                // Hapus relasi pendukung tutor jika belum ada transaksi/booking
                if ($user->tutorProfile) {
                    $tp = $user->tutorProfile;
                    $tp->subjects()->detach();
                    $tp->certifications()->delete();
                    $tp->availabilities()->delete();
                    $tp->delete();
                }

                // Hapus relasi pendukung user
                $user->chatMessages()->delete();
                $user->tokens()->delete();
                $user->delete();
            });

            return response()->json([
                'success' => true,
                'message' => "Pengguna {$user->name} berhasil dihapus dari sistem.",
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => "Gagal menghapus pengguna karena memiliki keterikatan data sistem. Silakan nonaktifkan akun (BANNED/SUSPENDED) sebagai gantinya.",
            ], 422);
        }
    }
}
