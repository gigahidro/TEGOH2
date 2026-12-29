<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\CoverageDistrict;
use App\Models\Subject;
use App\Models\TutorProfile;
use App\Models\User;
use App\Support\PortalContext;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(Request $request): Response
    {
        $role = PortalContext::lockedRole($request) ?? strtoupper($request->query('role', 'STUDENT'));
        if (!in_array($role, ['STUDENT', 'TUTOR'])) {
            $role = 'STUDENT';
        }

        $districts = CoverageDistrict::where('is_active', true)
            ->orderBy('city')
            ->orderBy('district_name')
            ->get(['id', 'province', 'city', 'district_name']);

        return Inertia::render('Auth/Register', [
            'initialRole' => $role,
            'districts' => $districts,
            'availableSubjects' => Subject::getActiveSubjectNames(),
        ]);
    }

    /**
     * Handle an incoming registration request.
     */
    public function store(Request $request): RedirectResponse
    {
        $role = PortalContext::lockedRole($request) ?? strtoupper($request->input('role', 'STUDENT'));
        if (!in_array($role, ['STUDENT', 'TUTOR'])) {
            $role = 'STUDENT';
        }

        if ($role === 'TUTOR') {
            $firebaseClaims = null;
            $firebaseToken = trim((string) $request->input('firebase_id_token', ''));
            if ($firebaseToken !== '') {
                try {
                    $firebaseClaims = app(\App\Services\FirebaseTokenVerifier::class)->verify($firebaseToken, false);
                } catch (\Throwable $e) {
                    return back()->withErrors([
                        'email' => 'Sesi verifikasi Firebase tidak valid. Silakan coba lagi.',
                    ])->withInput();
                }
            }
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|string|lowercase|email|max:255|unique:'.User::class,
                'phone' => 'required|string|max:25',
                'password' => ['required', 'confirmed', Rules\Password::defaults()],
                'university' => 'required|string|max:150',
                'major' => 'required|string|max:150',
                'semester' => 'required|integer|min:1|max:14',
                'hourly_rate' => 'nullable|numeric',
                'bio' => 'nullable|string|max:1000',
                'cv_file' => [
                    'required',
                    'file',
                    'max:10240', // Max 10MB
                    function ($attribute, $value, $fail) {
                        $ext = strtolower($value->getClientOriginalExtension());
                        $mime = $value->getMimeType();
                        $allowedMimes = [
                            'application/pdf',
                            'application/x-pdf',
                            'application/acrobat',
                            'applications/vnd.pdf',
                            'text/pdf',
                            'application/octet-stream',
                        ];
                        if ($ext !== 'pdf' && !in_array($mime, $allowedMimes)) {
                            $fail('Format berkas CV wajib berupa dokumen PDF (.pdf).');
                        }
                    },
                ],
                'subjects' => 'required|array|min:1',
                'subjects.*' => 'string|max:100',
                'coverage_district_ids' => 'required|array|min:1',
                'coverage_district_ids.*' => 'exists:coverage_districts,id',
            ], [
                'name.required' => 'Nama lengkap wajib diisi.',
                'email.required' => 'Alamat email aktif wajib diisi.',
                'email.email' => 'Format email tidak valid.',
                'email.unique' => 'Email ini sudah terdaftar. Silakan masuk atau gunakan email lain.',
                'phone.required' => 'Nomor WhatsApp / telepon wajib diisi.',
                'password.required' => 'Kata sandi wajib diisi.',
                'password.min' => 'Kata sandi minimal terdiri dari 8 karakter.',
                'password.confirmed' => 'Konfirmasi kata sandi tidak cocok. Pastikan kedua kolom sandi sama persis.',
                'university.required' => 'Nama perguruan tinggi / universitas wajib diisi.',
                'major.required' => 'Program studi / jurusan wajib diisi.',
                'semester.required' => 'Semester aktif wajib diisi.',
                'cv_file.required' => 'Wajib mengunggah file CV (format PDF).',
                'cv_file.mimes' => 'Format file CV harus berupa dokumen PDF.',
                'cv_file.max' => 'Ukuran file CV maksimal 10MB.',
                'subjects.required' => 'Pilih minimal satu mata pelajaran yang siap diajar.',
                'coverage_district_ids.required' => 'Pilih minimal satu zona/kecamatan jangkauan ajar.',
            ]);

            // Simpan file CV di disk privat
            $cvPath = $request->file('cv_file')->store('tutor_cvs', 'local');

            $user = User::create([
                'id' => (string) Str::uuid(),
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'password' => Hash::make($validated['password']),
                'role' => 'TUTOR',
                'status' => 'ACTIVE',
                'google_id' => ($firebaseClaims && ($firebaseClaims['provider'] ?? '') === 'google.com') ? $firebaseClaims['uid'] : null,
                'email_verified_at' => ($firebaseClaims && ($firebaseClaims['email_verified'] ?? false) && strtolower($firebaseClaims['email']) === strtolower($validated['email'])) ? now() : null,
            ]);

            $tutorProfile = TutorProfile::create([
                'id' => (string) Str::uuid(),
                'user_id' => $user->id,
                'university' => $validated['university'],
                'major' => $validated['major'],
                'semester' => $validated['semester'],
                'student_card_url' => null,
                'cv_url' => $cvPath,
                'bio' => $validated['bio'] ?? null,
                'subjects' => $validated['subjects'],
                'hourly_rate' => 50000.00, // Standar tarif honor tentor TEGOH: Rp 50.000 / jam
                'verification_status' => 'PENDING',
                'rating_avg' => 0.00,
                'total_reviews' => 0,
                'wallet_balance' => 0.00,
            ]);

            // Masukkan zona jangkauan ajar
            foreach ($validated['coverage_district_ids'] as $districtId) {
                DB::table('tutor_coverage_areas')->insert([
                    'id' => (string) Str::uuid(),
                    'tutor_id' => $tutorProfile->id,
                    'district_id' => $districtId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            app(\App\Services\FcmNotificationService::class)->notifyAdmins(
                eventType: 'TUTOR_REGISTERED',
                title: 'Pendaftar Tentor Baru',
                message: "{$user->name} ({$validated['university']}) menunggu verifikasi berkas.",
                extraData: ['tutor_id' => $tutorProfile->id],
            );
        } else {
            // Role STUDENT
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|string|lowercase|email|max:255|unique:'.User::class,
                'phone' => 'nullable|string|max:25',
                'password' => ['required', 'confirmed', Rules\Password::defaults()],
                'district_id' => 'required|exists:coverage_districts,id',
                'address' => 'required|string|max:500',
                'school_name' => 'nullable|string|max:150',
                'grade' => 'nullable|string|max:50',
            ], [
                'name.required' => 'Nama lengkap wajib diisi.',
                'email.required' => 'Alamat email aktif wajib diisi.',
                'email.email' => 'Format email tidak valid.',
                'email.unique' => 'Email ini sudah terdaftar. Silakan masuk atau gunakan email lain.',
                'password.required' => 'Kata sandi wajib diisi.',
                'password.min' => 'Kata sandi minimal terdiri dari 8 karakter.',
                'password.confirmed' => 'Konfirmasi kata sandi tidak cocok. Pastikan kedua kolom sandi sama persis.',
                'district_id.required' => 'Pilih zona/kecamatan domisili Anda.',
                'address.required' => 'Alamat lengkap bimbingan wajib diisi.',
            ]);

            $firebaseClaims = null;
            $firebaseToken = trim((string) $request->input('firebase_id_token', ''));
            if ($firebaseToken !== '') {
                try {
                    $firebaseClaims = app(\App\Services\FirebaseTokenVerifier::class)->verify($firebaseToken, false);
                } catch (\Throwable $e) {
                    return back()->withErrors([
                        'email' => 'Sesi verifikasi Firebase tidak valid. Silakan coba lagi.',
                    ])->withInput();
                }
            }

            $user = User::create([
                'id' => (string) Str::uuid(),
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'password' => Hash::make($validated['password']),
                'role' => 'STUDENT',
                'status' => 'ACTIVE',
                'google_id' => ($firebaseClaims && ($firebaseClaims['provider'] ?? '') === 'google.com') ? $firebaseClaims['uid'] : null,
                'email_verified_at' => ($firebaseClaims && ($firebaseClaims['email_verified'] ?? false) && strtolower($firebaseClaims['email']) === strtolower($validated['email'])) ? now() : null,
                'district_id' => $validated['district_id'],
                'address' => $validated['address'],
                'school_name' => $validated['school_name'] ?? null,
                'grade' => $validated['grade'] ?? null,
            ]);
        }

        event(new Registered($user));

        Auth::login($user);

        if (!$user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }

        return redirect(route('dashboard', absolute: false));
    }
}
