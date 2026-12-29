<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\DisputeController;
use App\Http\Controllers\TutorController;
use App\Http\Controllers\TutorCvController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\BankSoalController;
use App\Http\Controllers\LearningModuleController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\WalletController;
use App\Models\CoverageDistrict;
use App\Models\Subject;
use App\Models\TutorProfile;
use App\Models\Booking;
use App\Support\PortalContext;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

// CV tentor: hanya lewat tautan bertanda tangan yang diberikan ke admin dan pemilik profil
Route::get('/dokumen/cv/{tutorProfile}', TutorCvController::class)->middleware('signed:relative')->name('tutor.cv');

Route::get('/', function (Request $request) {
    $portal = PortalContext::resolve($request);

    if ($portal === PortalContext::GATEWAY) {
        try {
            $stats = [
                'districts_count' => CoverageDistrict::count(),
                'tutors_count' => TutorProfile::where('verification_status', 'APPROVED')
                    ->whereHas('user', fn($q) => $q->where('status', 'ACTIVE'))
                    ->count(),
                'completed_sessions' => Booking::where('status', 'COMPLETED')->count(),
            ];
        } catch (\Throwable $e) {
            $stats = ['districts_count' => 0, 'tutors_count' => 0, 'completed_sessions' => 0];
        }

        return Inertia::render('Landing/Gateway', [
            'canLogin' => Route::has('login'),
            'canRegister' => Route::has('register'),
            'stats' => $stats,
        ]);
    }

    if ($portal === PortalContext::TUTOR) {
        try {
            $stats = [
                'districts_count' => CoverageDistrict::count(),
                'tutors_count' => TutorProfile::where('verification_status', 'APPROVED')
                    ->whereHas('user', fn($q) => $q->where('status', 'ACTIVE'))
                    ->count(),
                'completed_sessions' => Booking::where('status', 'COMPLETED')->count(),
            ];
        } catch (\Throwable $e) {
            $stats = ['districts_count' => 0, 'tutors_count' => 0, 'completed_sessions' => 0];
        }

        return Inertia::render('Landing/Tutor', [
            'canLogin' => Route::has('login'),
            'canRegister' => Route::has('register'),
            'stats' => $stats,
        ]);
    }

    try {
        $districts = CoverageDistrict::orderBy('city')->orderBy('district_name')->get(['id', 'district_name', 'city']);
        $featuredTutors = TutorProfile::with('user')
            ->where('verification_status', 'APPROVED')
            ->whereHas('user', function ($q) {
                $q->where('status', 'ACTIVE');
            })
            ->orderByDesc('rating_avg')
            ->take(3)
            ->get()
            ->map(function ($tutor) {
                return [
                    'id' => $tutor->id,
                    'name' => $tutor->user->name ?? 'Tentor TEGOH',
                    'avatar_url' => $tutor->user->avatar_url ? asset('storage/' . $tutor->user->avatar_url) : null,
                    'university' => $tutor->university,
                    'major' => $tutor->major,
                    'hourly_rate' => (int) $tutor->hourly_rate,
                    'rating_avg' => (float) $tutor->rating_avg,
                    'total_reviews' => (int) $tutor->total_reviews,
                    'subjects' => is_string($tutor->subjects) ? json_decode($tutor->subjects, true) : ($tutor->subjects ?? []),
                    'bio' => $tutor->bio,
                ];
            });

        $stats = [
            'districts_count' => CoverageDistrict::count(),
            'tutors_count' => TutorProfile::where('verification_status', 'APPROVED')
                ->whereHas('user', fn($q) => $q->where('status', 'ACTIVE'))
                ->count(),
            'completed_sessions' => Booking::where('status', 'COMPLETED')->count(),
        ];
    } catch (\Throwable $e) {
        $districts = collect();
        $featuredTutors = collect();
        $stats = [
            'districts_count' => 0,
            'tutors_count' => 0,
            'completed_sessions' => 0,
        ];
    }

    $component = $portal === PortalContext::STUDENT ? 'Landing/Student' : 'Welcome';

    return Inertia::render($component, [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
        'districts' => $districts,
        'featuredTutors' => $featuredTutors,
        'stats' => $stats,
    ]);
});

Route::get('/dashboard', function () {
    $user = auth()->user();
    if (! $user) {
        return redirect()->route('login');
    }

    if ($user->role === 'TUTOR') {
        // --- DATA UNTUK TENTOR ---
        $tutorProfile = DB::table('tutor_profiles')->where('user_id', $user->id)->first();
        
        $upcomingBookings = [];
        $activeSlots = [];
        $coveredDistricts = [];

        if ($tutorProfile) {
            unset($tutorProfile->cv_url, $tutorProfile->student_card_url);
            $tutorProfile->subjects_list = is_string($tutorProfile->subjects) ? json_decode($tutorProfile->subjects, true) : ($tutorProfile->subjects ?? []);

            $today = now()->toDateString();
            $currentTime = now()->format('H:i:s');

            $upcomingBookings = DB::table('bookings')
                ->join('users', 'bookings.student_id', '=', 'users.id')
                ->where('bookings.tutor_id', $tutorProfile->id)
                ->whereDate('bookings.scheduled_date', '>=', $today)
                ->whereIn('bookings.status', ['PAID', 'CONFIRMED', 'CONFIRMED_BY_TUTOR', 'CHECKED_IN', 'IN_PROGRESS'])
                ->where(function ($query) use ($today, $currentTime) {
                    $query->whereDate('bookings.scheduled_date', '>', $today)
                        ->orWhere(function ($q) use ($currentTime) {
                            $q->whereIn('bookings.status', ['CHECKED_IN', 'IN_PROGRESS'])
                                ->orWhere(function ($sub) use ($currentTime) {
                                    $sub->whereIn('bookings.status', ['PAID', 'CONFIRMED', 'CONFIRMED_BY_TUTOR'])
                                        ->where('bookings.end_time', '>', $currentTime);
                                });
                        });
                })
                ->select('bookings.*', 'users.name as student_name', 'users.phone as student_phone', 'users.avatar_url as student_avatar_url')
                ->orderBy('bookings.scheduled_date', 'asc')
                ->orderBy('bookings.start_time', 'asc')
                ->get()
                ->map(function ($b) {
                    $b->checkin_pin = null; // Zero-trust PIN: Tidak diekspos ke antarmuka tentor
                    $b->student_avatar_full_url = $b->student_avatar_url ? asset('storage/' . $b->student_avatar_url) : null;
                    
                    $scheduledCarbon = \Carbon\Carbon::parse($b->scheduled_date);
                    $indonesianDays = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
                    $indonesianMonths = [
                        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
                        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
                    ];
                    $dayName = $indonesianDays[$scheduledCarbon->dayOfWeek] ?? '';
                    $monthName = $indonesianMonths[$scheduledCarbon->month] ?? '';
                    $b->formatted_date = "{$dayName}, {$scheduledCarbon->format('d')} {$monthName} {$scheduledCarbon->format('Y')}";
                    
                    return $b;
                });

            $activeSlots = DB::table('availability_slots')
                ->where('tutor_id', $tutorProfile->id)
                ->where('is_active', true)
                ->orderBy('day_of_week', 'asc')
                ->get();

            $coveredDistricts = DB::table('tutor_coverage_areas')
                ->join('coverage_districts', 'tutor_coverage_areas.district_id', '=', 'coverage_districts.id')
                ->where('tutor_coverage_areas.tutor_id', $tutorProfile->id)
                ->pluck('coverage_districts.district_name')
                ->toArray();
        }

        return Inertia::render('Tutor/Dashboard', [
            'profile' => $tutorProfile,
            'upcomingBookings' => $upcomingBookings,
            'activeSlots' => $activeSlots,
            'coveredDistricts' => $coveredDistricts,
        ]);
    }

    // --- DATA UNTUK MURID ---
    $studentDistrict = $user->district_id ? DB::table('coverage_districts')->where('id', $user->district_id)->first() : null;

    $districts = DB::table('coverage_districts')
        ->where('is_active', true)
        ->orderBy('city')
        ->orderBy('district_name')
        ->get(['id', 'city', 'district_name']);

    $availableSubjects = Subject::getActiveSubjectNames();

    $today = now()->toDateString();
    $currentTime = now()->format('H:i:s');

    $upcomingBookings = DB::table('bookings')
        ->join('tutor_profiles', 'bookings.tutor_id', '=', 'tutor_profiles.id')
        ->join('users', 'tutor_profiles.user_id', '=', 'users.id')
        ->where('bookings.student_id', $user->id)
        ->whereDate('bookings.scheduled_date', '>=', $today)
        ->whereIn('bookings.status', ['PAID', 'CONFIRMED', 'CONFIRMED_BY_TUTOR', 'CHECKED_IN', 'IN_PROGRESS'])
        ->where(function ($query) use ($today, $currentTime) {
            $query->whereDate('bookings.scheduled_date', '>', $today)
                ->orWhere(function ($q) use ($currentTime) {
                    $q->whereIn('bookings.status', ['CHECKED_IN', 'IN_PROGRESS'])
                        ->orWhere(function ($sub) use ($currentTime) {
                            $sub->whereIn('bookings.status', ['PAID', 'CONFIRMED', 'CONFIRMED_BY_TUTOR'])
                                ->where('bookings.end_time', '>', $currentTime);
                        });
                });
        })
        ->select('bookings.*', 'users.name as tutor_name', 'users.avatar_url as tutor_avatar_url', 'tutor_profiles.university', 'tutor_profiles.major')
        ->orderBy('bookings.scheduled_date', 'asc')
        ->orderBy('bookings.start_time', 'asc')
        ->get()
        ->map(function ($b) {
            $b->tutor_avatar_full_url = $b->tutor_avatar_url ? asset('storage/' . $b->tutor_avatar_url) : null;
            
            $scheduledCarbon = \Carbon\Carbon::parse($b->scheduled_date);
            $indonesianDays = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
            $indonesianMonths = [
                1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
                7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
            ];
            $dayName = $indonesianDays[$scheduledCarbon->dayOfWeek] ?? '';
            $monthName = $indonesianMonths[$scheduledCarbon->month] ?? '';
            $b->formatted_date = "{$dayName}, {$scheduledCarbon->format('d')} {$monthName} {$scheduledCarbon->format('Y')}";
            
            return $b;
        });

    $recommendedQuery = DB::table('tutor_profiles')
        ->join('users', 'tutor_profiles.user_id', '=', 'users.id')
        ->where('users.status', 'ACTIVE')
        ->where('tutor_profiles.verification_status', 'APPROVED')
        ->select('tutor_profiles.*', 'users.name', 'users.avatar_url');

    if ($user->district_id) {
        $recommendedQuery->orderByRaw("(SELECT count(*) FROM tutor_coverage_areas WHERE tutor_coverage_areas.tutor_id = tutor_profiles.id AND tutor_coverage_areas.district_id = ?) DESC", [$user->district_id]);
    }

    $rawTutors = $recommendedQuery->orderBy('tutor_profiles.rating_avg', 'desc')
        ->limit(4)
        ->get();

    $tutorIds = $rawTutors->pluck('id')->toArray();
    $coverageMap = empty($tutorIds) ? collect() : DB::table('tutor_coverage_areas')
        ->join('coverage_districts', 'tutor_coverage_areas.district_id', '=', 'coverage_districts.id')
        ->whereIn('tutor_coverage_areas.tutor_id', $tutorIds)
        ->select('tutor_coverage_areas.tutor_id', 'coverage_districts.district_name')
        ->get()
        ->groupBy('tutor_id');

    $recommendedTutors = $rawTutors->map(function ($t) use ($coverageMap) {
        $t->avatar_full_url = $t->avatar_url ? asset('storage/' . $t->avatar_url) : null;
        $t->subjects_list = is_string($t->subjects) ? json_decode($t->subjects, true) : ($t->subjects ?? []);
        $t->coverage_names = $coverageMap->get($t->id, collect())->pluck('district_name')->toArray();
        return $t;
    });

    $materials = DB::table('materials')
        ->orderBy('created_at', 'desc')
        ->limit(4)
        ->get();

    return Inertia::render('Student/Dashboard', [
        'upcomingBookings' => $upcomingBookings,
        'recommendedTutors' => $recommendedTutors,
        'materials' => $materials,
        'studentDistrict' => $studentDistrict,
        'districts' => $districts,
        'availableSubjects' => $availableSubjects,
    ]);
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware(['auth', 'verified'])->group(function () {
    // Portal Murid (STUDENT only)
    Route::middleware('portal.role:STUDENT')->group(function () {
        Route::get('/search', [StudentController::class, 'search'])->name('student.search');
        Route::get('/tutor/{id}', [StudentController::class, 'showTutor'])->whereUuid('id')->name('student.tutor_profile');
        Route::get('/tutor/{id}/book', [BookingController::class, 'create'])->whereUuid('id')->name('student.booking.create');
        Route::get('/schedule', [StudentController::class, 'schedule'])->name('student.schedule');

        Route::post('/bookings', [BookingController::class, 'store'])->name('student.booking.store');
        Route::post('/booking/{id}/snap-token', [BookingController::class, 'getSnapToken'])->name('student.booking.snap_token');
        Route::post('/booking/{id}/cancel', [BookingController::class, 'cancel'])->name('booking.cancel');
        Route::post('/booking/{id}/pay-wallet', [BookingController::class, 'payWithWallet'])->name('student.booking.pay_wallet');
        Route::post('/booking/{id}/mock-pay', [BookingController::class, 'mockPay'])->name('student.booking.mock_pay');
        Route::post('/booking/{id}/review', [BookingController::class, 'review'])->name('booking.review');

        // Wallet & Deposit / Withdraw Flow (Internal Escrow)
        Route::get('/wallet', [WalletController::class, 'index'])->name('student.wallet');
        Route::post('/wallet/top-up', [WalletController::class, 'storeTopUp'])->name('student.wallet.top_up');
        Route::post('/wallet/withdraw', [WalletController::class, 'storeWithdraw'])->name('student.wallet.withdraw');
    });

    // Portal Tentor (TUTOR only)
    Route::middleware('portal.role:TUTOR')->group(function () {
        Route::get('/tutor/schedule', [TutorController::class, 'schedule'])->name('tutor.schedule');
        Route::post('/tutor/schedule', [TutorController::class, 'updateSchedule'])->name('tutor.schedule.update');
        Route::get('/tutor/payouts', [TutorController::class, 'payouts'])->name('tutor.payouts');
        Route::post('/tutor/payouts', [TutorController::class, 'requestPayout'])->name('tutor.payouts.request');
        Route::get('/tutor/settings', [TutorController::class, 'settings'])->name('tutor.settings');
        Route::post('/tutor/settings', [TutorController::class, 'updateSettings'])->name('tutor.settings.update');

        Route::post('/booking/{id}/checkin', [BookingController::class, 'checkin'])->name('booking.checkin');
        Route::post('/booking/{id}/tutor-cancel', [BookingController::class, 'tutorCancel'])->name('booking.tutor_cancel');
    });

    // Bank Soal & Modul Belajar (Bersama: Murid & Tentor)
    Route::get('/bank-soal', [BankSoalController::class, 'index'])->name('bank_soal.index');
    Route::get('/bank-soal/{id}/download', [BankSoalController::class, 'download'])->name('bank_soal.download');

    // Modul Pembelajaran Interaktif Terpadu (PP + TP + DMI)
    Route::get('/learning-lab/launch', [LearningModuleController::class, 'launchExternalLab'])->name('learning_lab.launch');
    Route::get('/modul', [LearningModuleController::class, 'index'])->name('modules.index');
    Route::get('/modul/{slug}', [LearningModuleController::class, 'show'])->name('modules.show');
    Route::get('/modul/{slug}/rpp', [LearningModuleController::class, 'printRpp'])->name('modules.rpp');
    Route::get('/modul/{slug}/rpp/docx', [LearningModuleController::class, 'downloadDocx'])->name('modules.rpp.docx');
    Route::post('/modul/{slug}/progress', [LearningModuleController::class, 'saveProgress'])->name('modules.progress');
    Route::post('/modul/{slug}/quiz', [LearningModuleController::class, 'submitQuiz'])->name('modules.quiz.submit');

    // Detail Booking & Alur Bersama (Show otomatis membedakan Student/Booking/Show vs Tutor/Booking/Show)
    Route::get('/booking/{id}', [BookingController::class, 'show'])->name('student.booking.show');
    Route::get('/student/booking/{id}', function ($id) {
        return redirect()->route('student.booking.show', $id);
    });
    Route::post('/booking/{id}/check-status', [BookingController::class, 'checkPaymentStatus'])->name('booking.check_status');
    Route::post('/booking/{id}/confirm', [BookingController::class, 'confirm'])->name('booking.confirm');
    Route::post('/booking/{id}/reschedule/request', [BookingController::class, 'requestReschedule'])->name('booking.reschedule.request');
    Route::post('/booking/{id}/reschedule/approve', [BookingController::class, 'approveReschedule'])->name('booking.reschedule.approve');
    Route::post('/booking/{id}/reschedule/reject', [BookingController::class, 'rejectReschedule'])->name('booking.reschedule.reject');
    Route::post('/bookings/{id}/dispute', [DisputeController::class, 'store'])->name('booking.dispute');
    Route::post('/booking/{id}/dispute', [DisputeController::class, 'store']);

    // User Profile Hub & Edit
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar.update');
    Route::delete('/profile/avatar', [ProfileController::class, 'deleteAvatar'])->name('profile.avatar.delete');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::delete('/profile/destroy', [ProfileController::class, 'destroy']);

    // Riwayat Belajar & Sesi (History)
    Route::get('/history', [HistoryController::class, 'index'])->name('history.index');

    // Chat & User Presence
    Route::get('/chats', [ChatController::class, 'index'])->name('chats.index');
    Route::get('/chat/{booking_id}', [ChatController::class, 'show'])->name('chat.show');
    Route::post('/chat/{booking_id}', [ChatController::class, 'store'])->name('chat.store');
    Route::get('/chat/{booking_id}/partner-status', [ChatController::class, 'partnerStatus'])->name('chat.partner_status');
    Route::post('/user/ping', [ChatController::class, 'ping'])->name('user.ping');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read_all');
});

// Midtrans Payment Webhooks (No CSRF & No Session Auth required)
Route::match(['get', 'post', 'head'], '/webhooks/payment/midtrans', [\App\Http\Controllers\Api\MidtransWebhookController::class, 'handle'])->name('midtrans.webhook');
Route::match(['get', 'post', 'head'], '/api/v1/webhooks/payment/midtrans', [\App\Http\Controllers\Api\MidtransWebhookController::class, 'handle'])->name('midtrans.webhook.v1');

require __DIR__.'/auth.php';

// Unduh Berkas Aplikasi Android TEGOH Admin Mobile
Route::get('/download/admin-apk', function () {
    $path = public_path('download/tegoh-admin.apk');
    if (!file_exists($path)) {
        abort(404, 'Berkas APK TEGOH Admin belum tersedia.');
    }
    return response()->download($path, 'tegoh-admin.apk', [
        'Content-Type' => 'application/vnd.android.package-archive',
    ]);
})->name('admin.download.apk');

// Redirect jalur pratinjau admin lama ke /admin/
Route::any('/admin-preview/{any?}', function () {
    return redirect('/admin/', 301);
})->where('any', '.*');

