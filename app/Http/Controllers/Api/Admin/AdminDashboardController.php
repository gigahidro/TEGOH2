<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payout;
use App\Models\TutorProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminDashboardController extends Controller
{
    public function stats(Request $request)
    {
        $totalTutors = TutorProfile::count();
        $pendingTutors = TutorProfile::where('verification_status', 'PENDING')->count();
        $totalStudents = User::where('role', 'STUDENT')->count();
        $totalBookings = Booking::count();
        $completedBookings = Booking::where('status', 'COMPLETED')->count();
        $totalRevenue = Booking::where('status', 'COMPLETED')->sum('total_amount');
        $pendingPayoutsCount = Payout::where('status', 'PENDING')->count();
        $pendingPayoutsAmount = Payout::where('status', 'PENDING')->sum('amount');

        return response()->json([
            'success' => true,
            'data' => [
                'total_tutors' => $totalTutors,
                'pending_tutors' => $pendingTutors,
                'total_students' => $totalStudents,
                'total_bookings' => $totalBookings,
                'completed_bookings' => $completedBookings,
                'total_revenue' => (float) $totalRevenue,
                'pending_payouts_count' => $pendingPayoutsCount,
                'pending_payouts_amount' => (float) $pendingPayoutsAmount,
            ],
        ]);
    }

    public function notifications(Request $request)
    {
        $notifications = DB::table('notifications')
            ->latest()
            ->limit(20)
            ->get()
            ->map(function ($item) {
                $item->data = json_decode($item->data, true);
                return $item;
            });

        $unreadCount = DB::table('notifications')
            ->whereNull('read_at')
            ->count();

        return response()->json([
            'success' => true,
            'data' => [
                'notifications' => $notifications,
                'unread_count' => $unreadCount,
            ],
        ]);
    }
}
