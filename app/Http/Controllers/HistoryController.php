<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\TutorProfile;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;

class HistoryController extends Controller
{
    /**
     * Tampilkan riwayat bimbingan belajar & transaksi untuk Siswa atau Tentor.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $selectedTab = $request->query('tab', 'all');

        $isTutor = $user->role === 'TUTOR';
        $tutorProfile = null;

        if ($isTutor) {
            $tutorProfile = TutorProfile::where('user_id', $user->id)->first();
        }

        // Base query
        if ($isTutor) {
            if (!$tutorProfile) {
                return Inertia::render('History/Index', [
                    'bookings' => [],
                    'selectedTab' => $selectedTab,
                    'counts' => ['all' => 0, 'upcoming' => 0, 'completed' => 0, 'cancelled' => 0],
                    'isTutor' => true,
                ]);
            }

            $query = Booking::with(['student.district', 'district', 'review', 'transaction'])
                ->where('tutor_id', $tutorProfile->id);

            // Tab counts for Tutor
            $counts = [
                'all' => Booking::where('tutor_id', $tutorProfile->id)->count(),
                'upcoming' => Booking::where('tutor_id', $tutorProfile->id)
                    ->whereIn('status', ['PAID', 'CONFIRMED_BY_TUTOR', 'IN_PROGRESS', 'DISPUTED'])
                    ->count(),
                'completed' => Booking::where('tutor_id', $tutorProfile->id)
                    ->where('status', 'COMPLETED')
                    ->count(),
                'cancelled' => Booking::where('tutor_id', $tutorProfile->id)
                    ->whereIn('status', ['CANCELLED', 'PENDING_PAYMENT'])
                    ->count(),
            ];
        } else {
            $query = Booking::with(['tutor.user', 'district', 'review', 'transaction'])
                ->where('student_id', $user->id);

            // Tab counts for Student
            $counts = [
                'all' => Booking::where('student_id', $user->id)->count(),
                'upcoming' => Booking::where('student_id', $user->id)
                    ->whereIn('status', ['PAID', 'CONFIRMED_BY_TUTOR', 'IN_PROGRESS', 'DISPUTED'])
                    ->count(),
                'completed' => Booking::where('student_id', $user->id)
                    ->where('status', 'COMPLETED')
                    ->count(),
                'cancelled' => Booking::where('student_id', $user->id)
                    ->whereIn('status', ['CANCELLED', 'PENDING_PAYMENT'])
                    ->count(),
            ];
        }

        // Apply tab filter
        if ($selectedTab === 'upcoming') {
            $query->whereIn('status', ['PAID', 'CONFIRMED_BY_TUTOR', 'IN_PROGRESS', 'DISPUTED']);
        } elseif ($selectedTab === 'completed') {
            $query->where('status', 'COMPLETED');
        } elseif ($selectedTab === 'cancelled') {
            $query->whereIn('status', ['CANCELLED', 'PENDING_PAYMENT']);
        }

        $bookings = $query->orderBy('scheduled_date', 'desc')
            ->orderBy('start_time', 'desc')
            ->get()
            ->map(function ($b) use ($isTutor) {
                // Partner details
                if ($isTutor) {
                    $b->partner_name = $b->student ? $b->student->name : 'Siswa';
                    $b->partner_avatar_url = $b->student && $b->student->avatar_url ? asset('storage/' . $b->student->avatar_url) : null;
                    $b->partner_subtext = ($b->student?->school_name ?? 'Siswa SMA') . ($b->student?->grade ? ' • ' . $b->student->grade : '');
                } else {
                    $b->partner_name = $b->tutor && $b->tutor->user ? $b->tutor->user->name : 'Tentor';
                    $b->partner_avatar_url = $b->tutor && $b->tutor->user && $b->tutor->user->avatar_url ? asset('storage/' . $b->tutor->user->avatar_url) : null;
                    $b->partner_subtext = ($b->tutor?->university ?? 'Tentor') . ($b->tutor?->major ? ' • ' . $b->tutor->major : '');
                }

                // Format Indonesian Date
                $scheduledCarbon = Carbon::parse($b->scheduled_date);
                $indonesianDays = [
                    0 => 'Minggu', 1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu',
                    4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu'
                ];
                $indonesianMonths = [
                    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
                ];

                $dayName = $indonesianDays[$scheduledCarbon->dayOfWeek] ?? '';
                $monthName = $indonesianMonths[$scheduledCarbon->month] ?? '';
                $b->formatted_date = "{$dayName}, {$scheduledCarbon->format('d')} {$monthName} {$scheduledCarbon->format('Y')}";
                $b->formatted_time = substr($b->start_time, 0, 5) . ' - ' . substr($b->end_time, 0, 5) . ' WIB';

                return $b;
            });

        return Inertia::render('History/Index', [
            'bookings' => $bookings,
            'selectedTab' => $selectedTab,
            'counts' => $counts,
            'isTutor' => $isTutor,
        ]);
    }
}
