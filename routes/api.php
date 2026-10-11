<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Admin\AdminAuthController;
use App\Http\Controllers\Api\Admin\AdminDashboardController;
use App\Http\Controllers\Api\Admin\AdminTutorController;
use App\Http\Controllers\Api\Admin\AdminPayoutController;
use App\Http\Controllers\Api\Admin\AdminBookingController;
use App\Http\Controllers\Api\Admin\AdminDisputeController;

Route::prefix('admin')->group(function () {
    // Public / Auth routes
    Route::post('/auth/login', [AdminAuthController::class, 'login']);

    // Protected admin routes
    Route::middleware(['auth:sanctum', \App\Http\Middleware\AdminApiMiddleware::class])->group(function () {
        Route::get('/auth/me', [AdminAuthController::class, 'me']);
        Route::post('/auth/logout', [AdminAuthController::class, 'logout']);

        Route::get('/dashboard/stats', [AdminDashboardController::class, 'stats']);
        Route::get('/notifications', [AdminDashboardController::class, 'notifications']);

        Route::get('/tutors/pending', [AdminTutorController::class, 'pending']);
        Route::post('/tutors/{id}/action', [AdminTutorController::class, 'action']);

        Route::get('/payouts', [AdminPayoutController::class, 'index']);
        Route::post('/payouts/{id}/action', [AdminPayoutController::class, 'action']);

        Route::get('/bookings', [AdminBookingController::class, 'index']);
        Route::get('/bookings/{id}', [AdminBookingController::class, 'show']);

        Route::get('/disputes', [AdminDisputeController::class, 'index']);
        Route::post('/disputes/{id}/resolve', [AdminDisputeController::class, 'resolve']);
    });
});

Route::middleware(['auth:sanctum'])->group(function () {
    Route::get('/disputes', [AdminDisputeController::class, 'index']);
    Route::post('/disputes/{id}/resolve', [AdminDisputeController::class, 'resolve']);
});
