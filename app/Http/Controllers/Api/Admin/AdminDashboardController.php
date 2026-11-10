<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payout;
use App\Models\TutorProfile;
use App\Models\User;
use App\Models\WalletTransaction;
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
        $escrowHeld = Booking::whereIn('status', ['PAID', 'CONFIRMED', 'CHECKED_IN', 'IN_PROGRESS'])->sum('total_amount');
        $activeSessions = Booking::whereIn('status', ['CHECKED_IN', 'IN_PROGRESS'])->count();
        $pendingTopUpsCount = WalletTransaction::where('type', 'TOP_UP')->where('status', 'PENDING')->count();
        $pendingWithdrawalsCount = WalletTransaction::where('type', 'WITHDRAWAL')->where('status', 'PENDING')->count();

        // Statistik pendapatan sesi selesai selama 7 hari terakhir, dikelompokkan per hari
        $dayLabels = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        $startOfWeek = now()->subDays(6)->startOfDay();
        $revenueByDay = Booking::where('status', 'COMPLETED')
            ->whereBetween('scheduled_date', [$startOfWeek->toDateString(), now()->toDateString()])
            ->selectRaw('DATE(scheduled_date) as date, SUM(total_amount) as amount')
            ->groupBy('date')
            ->pluck('amount', 'date');

        $weeklyRevenue = collect(range(6, 0))->map(function ($offset) use ($dayLabels, $revenueByDay) {
            $date = now()->subDays($offset)->toDateString();
            $carbon = now()->startOfDay()->subDays($offset);

            return [
                'day' => $dayLabels[$carbon->dayOfWeek],
                'date' => $date,
                'amount' => (float) ($revenueByDay[$date] ?? 0),
            ];
        })->values();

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
                'escrow_held_amount' => (float) $escrowHeld,
                'active_sessions_count' => $activeSessions,
                'pending_topups_count' => $pendingTopUpsCount,
                'pending_withdrawals_count' => $pendingWithdrawalsCount,
                'weekly_revenue' => $weeklyRevenue,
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
