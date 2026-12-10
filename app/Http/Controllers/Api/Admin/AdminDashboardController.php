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
        $totalTutors = TutorProfile::where('verification_status', 'APPROVED')->count();
        $pendingTutors = TutorProfile::where('verification_status', 'PENDING')->count();
        $totalStudents = User::where('role', 'STUDENT')->count();
        $totalBookings = Booking::count();
        $completedQuery = Booking::where('status', 'COMPLETED');
        $completedBookings = (clone $completedQuery)->count();
        $netRevenue = (float) (clone $completedQuery)->sum('platform_fee');
        $grossRevenue = (float) (clone $completedQuery)->sum('total_amount');

        $pendingPayoutsCount = Payout::where('status', 'PENDING')->count();
        $pendingPayoutsAmount = Payout::where('status', 'PENDING')->sum('amount');

        $unfinishedStatuses = ['PAID', 'CONFIRMED', 'CHECKED_IN', 'IN_PROGRESS'];
        $unfinishedSessionsCount = Booking::whereIn('status', $unfinishedStatuses)->count();
        $escrowHeld = Booking::whereIn('status', $unfinishedStatuses)->sum('total_amount');
        $activeSessions = Booking::whereIn('status', ['CHECKED_IN', 'IN_PROGRESS'])->count();

        $pendingTopUpsCount = WalletTransaction::where('type', 'TOP_UP')->where('status', 'PENDING')->count();
        $pendingWithdrawalsQuery = WalletTransaction::where('type', 'WITHDRAWAL')->where('status', 'PENDING');
        $pendingWithdrawalsCount = (clone $pendingWithdrawalsQuery)->count();
        $pendingWithdrawalsAmount = (float) (clone $pendingWithdrawalsQuery)->sum('amount');

        $tutorWalletBalance = (float) TutorProfile::sum('wallet_balance');
        // Saldo murid yang mengajukan withdraw sudah terpotong saat request, sehingga dijumlahkan kembali ke kewajiban dana murid di platform
        $studentWalletBalance = (float) User::where('role', 'STUDENT')->sum('wallet_balance') + $pendingWithdrawalsAmount;

        // Statistik pendapatan bersih platform (platform_fee) selama 7 hari terakhir
        $dayLabels = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        $startOfWeek = now()->subDays(6)->startOfDay();
        $revenueByDay = Booking::where('status', 'COMPLETED')
            ->whereBetween('scheduled_date', [$startOfWeek->toDateString(), now()->toDateString()])
            ->selectRaw('DATE(scheduled_date) as date, SUM(platform_fee) as amount')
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
                'total_revenue' => $netRevenue,
                'gross_revenue' => $grossRevenue,
                'tutor_wallet_balance' => $tutorWalletBalance,
                'student_wallet_balance' => $studentWalletBalance,
                'pending_payouts_count' => $pendingPayoutsCount,
                'pending_payouts_amount' => (float) $pendingPayoutsAmount,
                'escrow_held_amount' => (float) $escrowHeld,
                'unfinished_sessions_count' => $unfinishedSessionsCount,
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

    public function markNotificationRead(string $id)
    {
        $updated = DB::table('notifications')
            ->where('id', $id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json([
            'success' => true,
            'updated' => $updated > 0,
        ]);
    }

    public function markAllNotificationsRead()
    {
        DB::table('notifications')
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json([
            'success' => true,
        ]);
    }
}
