<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\TutorController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ChatController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/dashboard', function () {
    $user = auth()->user();

    if ($user->role === 'TUTOR') {
        // --- DATA UNTUK TENTOR ---
        $tutorProfile = DB::table('tutor_profiles')->where('user_id', $user->id)->first();
        
        $upcomingBookings = [];
        $activeSlots = [];
        if ($tutorProfile) {
            $upcomingBookings = DB::table('bookings')
                ->join('users', 'bookings.student_id', '=', 'users.id')
                ->where('bookings.tutor_id', $tutorProfile->id)
                ->select('bookings.*', 'users.name as student_name', 'users.phone as student_phone')
                ->orderBy('scheduled_date', 'asc')
                ->get();

            $activeSlots = DB::table('availability_slots')
                ->where('tutor_id', $tutorProfile->id)
                ->where('is_active', true)
                ->orderBy('day_of_week', 'asc')
                ->get();
        }

        return Inertia::render('Tutor/Dashboard', [
            'profile' => $tutorProfile,
            'upcomingBookings' => $upcomingBookings,
            'activeSlots' => $activeSlots,
        ]);
    }

    // --- DATA UNTUK MURID ---
    $upcomingBookings = DB::table('bookings')
        ->join('tutor_profiles', 'bookings.tutor_id', '=', 'tutor_profiles.id')
        ->join('users', 'tutor_profiles.user_id', '=', 'users.id')
        ->where('bookings.student_id', $user->id)
        ->select('bookings.*', 'users.name as tutor_name', 'tutor_profiles.university', 'tutor_profiles.major')
        ->orderBy('scheduled_date', 'asc')
        ->get();

    $recommendedTutors = DB::table('tutor_profiles')
        ->join('users', 'tutor_profiles.user_id', '=', 'users.id')
        ->where('tutor_profiles.verification_status', 'APPROVED')
        ->select('tutor_profiles.*', 'users.name')
        ->limit(2)
        ->get();

    $materials = DB::table('materials')
        ->orderBy('created_at', 'desc')
        ->limit(2)
        ->get();

    return Inertia::render('Student/Dashboard', [
        'upcomingBookings' => $upcomingBookings,
        'recommendedTutors' => $recommendedTutors,
        'materials' => $materials,
    ]);
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/search', [StudentController::class, 'search'])->name('student.search');
    Route::get('/tutor/{id}', [StudentController::class, 'showTutor'])->name('student.tutor_profile');

    // Booking & Escrow Flow
    Route::get('/tutor/{id}/book', [BookingController::class, 'create'])->name('student.booking.create');
    Route::post('/bookings', [BookingController::class, 'store'])->name('student.booking.store');
    Route::get('/booking/{id}', [BookingController::class, 'show'])->name('student.booking.show');
    Route::post('/booking/{id}/mock-pay', [BookingController::class, 'mockPay'])->name('student.booking.mock_pay');
    Route::post('/booking/{id}/checkin', [BookingController::class, 'checkin'])->name('booking.checkin');
    Route::post('/booking/{id}/confirm', [BookingController::class, 'confirm'])->name('booking.confirm');
    Route::post('/booking/{id}/review', [BookingController::class, 'review'])->name('booking.review');

    // Tutor Schedule (Availability Slots) & Payouts
    Route::get('/tutor/schedule', [TutorController::class, 'schedule'])->name('tutor.schedule');
    Route::post('/tutor/schedule', [TutorController::class, 'updateSchedule'])->name('tutor.schedule.update');
    Route::get('/tutor/payouts', [TutorController::class, 'payouts'])->name('tutor.payouts');
    Route::post('/tutor/payouts', [TutorController::class, 'requestPayout'])->name('tutor.payouts.request');
    Route::post('/admin/payouts/{id}/process', [TutorController::class, 'processPayout'])->name('admin.payouts.process');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/chats', [ChatController::class, 'index'])->name('chats.index');
    Route::get('/chat/{booking_id}', [ChatController::class, 'show'])->name('chat.show');
    Route::post('/chat/{booking_id}', [ChatController::class, 'store'])->name('chat.store');
});

require __DIR__.'/auth.php';
