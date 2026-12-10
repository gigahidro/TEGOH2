<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Admin\AdminAuthController;
use App\Http\Controllers\Api\Admin\AdminDashboardController;
use App\Http\Controllers\Api\Admin\AdminTutorController;
use App\Http\Controllers\Api\Admin\AdminPayoutController;
use App\Http\Controllers\Api\Admin\AdminBookingController;
use App\Http\Controllers\Api\Admin\AdminDisputeController;
use App\Http\Controllers\Api\Admin\AdminMaterialController;
use App\Http\Controllers\Api\Admin\AdminWalletController;
use App\Http\Controllers\Api\Admin\AdminUserController;
use App\Http\Controllers\Api\Admin\AdminSubjectController;
use App\Http\Controllers\Api\Admin\AdminDistrictController;

Route::prefix('admin')->group(function () {
    // Public / Auth routes (rate limited to prevent brute force)
    Route::post('/auth/login', [AdminAuthController::class, 'login'])->middleware('throttle:10,1');
    Route::post('/auth/google', [AdminAuthController::class, 'loginWithGoogle'])->middleware('throttle:10,1');

    // Protected admin routes
    Route::middleware(['auth:sanctum', 'admin.api'])->group(function () {
        Route::get('/auth/me', [AdminAuthController::class, 'me']);
        Route::post('/auth/logout', [AdminAuthController::class, 'logout']);

        Route::get('/dashboard/stats', [AdminDashboardController::class, 'stats']);
        Route::get('/notifications', [AdminDashboardController::class, 'notifications']);
        Route::post('/notifications/{id}/read', [AdminDashboardController::class, 'markNotificationRead']);
        Route::post('/notifications/read-all', [AdminDashboardController::class, 'markAllNotificationsRead']);

        Route::get('/tutors/pending', [AdminTutorController::class, 'pending']);
        Route::post('/tutors/{id}/action', [AdminTutorController::class, 'action']);

        Route::get('/payouts', [AdminPayoutController::class, 'index']);
        Route::post('/payouts/{id}/action', [AdminPayoutController::class, 'action']);

        Route::get('/bookings', [AdminBookingController::class, 'index']);
        Route::get('/bookings/{id}', [AdminBookingController::class, 'show']);

        Route::get('/disputes', [AdminDisputeController::class, 'index']);
        Route::post('/disputes/{id}/resolve', [AdminDisputeController::class, 'resolve']);

        Route::get('/materials', [AdminMaterialController::class, 'index']);
        Route::post('/materials', [AdminMaterialController::class, 'store']);
        Route::delete('/materials/{id}', [AdminMaterialController::class, 'destroy']);

        // Verifikasi Deposit & Penarikan Saldo Dompet (Wallet) untuk Aplikasi Admin Dart/Flutter
        Route::get('/wallet-transactions', [AdminWalletController::class, 'index']);
        Route::post('/wallet-transactions/{id}/action', [AdminWalletController::class, 'action']);

        // Manajemen Pengguna (CRUD Users: Siswa, Tentor, Admin)
        Route::get('/users', [AdminUserController::class, 'index']);
        Route::post('/users', [AdminUserController::class, 'store']);
        Route::get('/users/{id}', [AdminUserController::class, 'show']);
        Route::put('/users/{id}', [AdminUserController::class, 'update']);
        Route::delete('/users/{id}', [AdminUserController::class, 'destroy']);

        // Manajemen Mata Pelajaran (Subjects)
        Route::get('/subjects', [AdminSubjectController::class, 'index']);
        Route::post('/subjects', [AdminSubjectController::class, 'store']);
        Route::get('/subjects/{id}', [AdminSubjectController::class, 'show']);
        Route::put('/subjects/{id}', [AdminSubjectController::class, 'update']);
        Route::delete('/subjects/{id}', [AdminSubjectController::class, 'destroy']);

        // Manajemen Zona Wilayah (Coverage Districts)
        Route::get('/districts', [AdminDistrictController::class, 'index']);
        Route::post('/districts', [AdminDistrictController::class, 'store']);
        Route::get('/districts/{id}', [AdminDistrictController::class, 'show']);
        Route::put('/districts/{id}', [AdminDistrictController::class, 'update']);
        Route::delete('/districts/{id}', [AdminDistrictController::class, 'destroy']);
    });
});

