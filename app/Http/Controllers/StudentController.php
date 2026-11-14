<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\CoverageDistrict;
use App\Models\TutorProfile;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class StudentController extends Controller
{
    protected array $availableSubjects = [
        'Matematika SMA',
        'Fisika SMA',
        'Kimia SMA',
        'Biologi SMA',
        'Bahasa Inggris SMA',
        'Bahasa Indonesia SMA',
        'Ekonomi SMA',
        'Geografi SMA',
        'Sosiologi SMA',
        'Sejarah SMA',
        'Persiapan UTBK/SNBT',
    ];

    public function search(Request $request)
    {
        $query = $request->input('q', '');
        $subject = $request->input('subject', '');
        $districtId = $request->input('district_id');

        $user = auth()->user();
        $isDefaultDistrict = false;
        if (!$request->has('district_id') && $user && $user->role === 'STUDENT' && $user->district_id) {
            $districtId = $user->district_id;
            $isDefaultDistrict = true;
        }

        $tutorsQuery = DB::table('tutor_profiles')
            ->join('users', 'tutor_profiles.user_id', '=', 'users.id')
            ->select('tutor_profiles.*', 'users.name', 'users.avatar_url', 'users.phone')
            ->where('users.role', 'TUTOR')
            ->where('users.status', 'ACTIVE')
            ->where('tutor_profiles.verification_status', 'APPROVED');

        if ($districtId) {
            $tutorsQuery->whereExists(function ($q) use ($districtId) {
                $q->select(DB::raw(1))
                    ->from('tutor_coverage_areas')
                    ->whereColumn('tutor_coverage_areas.tutor_id', 'tutor_profiles.id')
                    ->where('tutor_coverage_areas.district_id', $districtId);
            });
        }

        if ($subject) {
            $tutorsQuery->where(function ($q) use ($subject) {
                $q->whereJsonContains('tutor_profiles.subjects', $subject)
                  ->orWhere('tutor_profiles.major', 'like', "%{$subject}%");
            });
        }

        if ($query) {
            $tutorsQuery->where(function ($q) use ($query) {
                $q->where('users.name', 'like', "%{$query}%")
                  ->orWhere('tutor_profiles.university', 'like', "%{$query}%")
                  ->orWhere('tutor_profiles.major', 'like', "%{$query}%")
                  ->orWhere('tutor_profiles.bio', 'like', "%{$query}%");
            });
        }

        $tutors = $tutorsQuery->orderBy('tutor_profiles.rating_avg', 'desc')->get()->map(function ($tutor) {
            $tutor->avatar_full_url = $tutor->avatar_url ? asset('storage/' . $tutor->avatar_url) : null;
            $tutor->subjects_list = is_string($tutor->subjects) ? json_decode($tutor->subjects, true) : ($tutor->subjects ?? []);
            
            $districts = DB::table('tutor_coverage_areas')
                ->join('coverage_districts', 'tutor_coverage_areas.district_id', '=', 'coverage_districts.id')
                ->where('tutor_coverage_areas.tutor_id', $tutor->id)
                ->pluck('coverage_districts.district_name')
                ->toArray();
            $tutor->coverage_names = $districts;

            return $tutor;
        });

        $allDistricts = CoverageDistrict::where('is_active', true)
            ->orderBy('city')
            ->orderBy('district_name')
            ->get(['id', 'city', 'district_name']);

        $selectedDistrict = $districtId ? CoverageDistrict::find($districtId) : null;

        return Inertia::render('Student/Search', [
            'tutors' => $tutors,
            'query' => $query,
            'selectedSubject' => $subject,
            'selectedDistrictId' => $districtId ? (int)$districtId : null,
            'selectedDistrict' => $selectedDistrict,
            'isDefaultDistrict' => $isDefaultDistrict,
            'districts' => $allDistricts,
            'availableSubjects' => $this->availableSubjects,
        ]);
    }

    public function showTutor($id)
    {
        $tutor = DB::table('tutor_profiles')
            ->join('users', 'tutor_profiles.user_id', '=', 'users.id')
            ->select('tutor_profiles.*', 'users.name', 'users.avatar_url', 'users.phone')
            ->where('tutor_profiles.id', $id)
            ->where('users.status', 'ACTIVE')
            ->where('tutor_profiles.verification_status', 'APPROVED')
            ->first();

        if (!$tutor) return abort(404, 'Tentor tidak ditemukan atau akun sedang dinonaktifkan.');

        $tutor->avatar_full_url = $tutor->avatar_url ? asset('storage/' . $tutor->avatar_url) : null;
        $tutor->subjects_list = is_string($tutor->subjects) ? json_decode($tutor->subjects, true) : ($tutor->subjects ?? []);

        $coverageDistricts = DB::table('tutor_coverage_areas')
            ->join('coverage_districts', 'tutor_coverage_areas.district_id', '=', 'coverage_districts.id')
            ->where('tutor_coverage_areas.tutor_id', $id)
            ->select('coverage_districts.id', 'coverage_districts.city', 'coverage_districts.district_name')
            ->get();
        $tutor->coverage_districts = $coverageDistricts;

        $rawSlots = DB::table('availability_slots')
            ->where('tutor_id', $id)
            ->where('is_active', true)
            ->orderBy('start_time', 'asc')
            ->get()
            ->groupBy('day_of_week');

        $dayNames = [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            0 => 'Minggu',
        ];

        $dayOrder = [1, 2, 3, 4, 5, 6, 0];
        $availabilityDays = [];
        foreach ($dayOrder as $dayNum) {
            $slotsForDay = $rawSlots->get($dayNum, collect());
            $sessions = $slotsForDay->map(function ($s) {
                return [
                    'id' => $s->id,
                    'start_time' => substr($s->start_time, 0, 5),
                    'end_time' => substr($s->end_time, 0, 5),
                    'formatted_time' => substr($s->start_time, 0, 5) . ' - ' . substr($s->end_time, 0, 5) . ' WIB',
                ];
            })->values()->all();

            $availabilityDays[] = [
                'day_of_week' => $dayNum,
                'day_name' => $dayNames[$dayNum],
                'is_active' => count($sessions) > 0,
                'total_sessions' => count($sessions),
                'sessions' => $sessions,
            ];
        }

        $reviews = DB::table('reviews')
            ->join('users', 'reviews.student_id', '=', 'users.id')
            ->where('reviews.tutor_id', $id)
            ->select('reviews.*', 'users.name as student_name', 'users.avatar_url as student_avatar_url')
            ->orderBy('reviews.created_at', 'desc')
            ->get()
            ->map(function ($rev) {
                $rev->student_avatar_full_url = $rev->student_avatar_url ? asset('storage/' . $rev->student_avatar_url) : null;
                return $rev;
            });

        return Inertia::render('Student/TutorProfile', [
            'tutor' => $tutor,
            'availabilityDays' => $availabilityDays,
            'availabilitySlots' => $availabilityDays,
            'reviews' => $reviews
        ]);
    }

    /**
     * Halaman Jadwal Belajar Siswa (Figma: Jadwal siswa.png).
     */
    public function schedule(Request $request)
    {
        $user = auth()->user();
        if ($user->role === 'TUTOR') {
            return redirect()->route('tutor.schedule');
        }

        $today = Carbon::today();

        // Tanggal yang dipilih (default hari ini)
        $selectedDateStr = $request->query('date', $today->toDateString());
        try {
            $selectedDate = Carbon::parse($selectedDateStr);
        } catch (\Exception $e) {
            $selectedDate = $today->copy();
        }

        // Jangan biarkan navigasi ke tanggal sebelum hari ini
        if ($selectedDate->lt($today)) {
            $selectedDate = $today->copy();
        }

        // Tentukan awal minggu (Senin) dan akhir minggu (Minggu)
        $startOfWeek = $selectedDate->copy()->startOfWeek(Carbon::MONDAY);
        $endOfWeek = $startOfWeek->copy()->addDays(6)->endOfDay();

        // Ambil semua booking murid dalam rentang minggu tersebut untuk penanda dot
        // Jangan sertakan booking yang dibatalkan (CANCELLED)
        $weekBookings = Booking::with(['tutor.user'])
            ->where('student_id', $user->id)
            ->whereDate('scheduled_date', '>=', $startOfWeek->toDateString())
            ->whereDate('scheduled_date', '<=', $endOfWeek->toDateString())
            ->whereNotIn('status', ['CANCELLED'])
            ->get();

        $indonesianDayShort = [
            1 => 'SEN',
            2 => 'SEL',
            3 => 'RAB',
            4 => 'KAM',
            5 => 'JUM',
            6 => 'SAB',
            0 => 'MIN',
        ];

        $indonesianMonths = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];

        // Buat 7 hari strip kalender horizontal
        $weekDays = [];
        for ($i = 0; $i < 7; $i++) {
            $dayDate = $startOfWeek->copy()->addDays($i);
            $dayDateStr = $dayDate->toDateString();
            $dayOfWeek = $dayDate->dayOfWeek; // 0=Sunday, 1=Monday...

            $isPast = $dayDate->lt($today);
            $hasActiveBookings = $weekBookings->filter(function ($b) use ($dayDateStr) {
                return Carbon::parse($b->scheduled_date)->toDateString() === $dayDateStr;
            })->count();

            $weekDays[] = [
                'day_short' => $indonesianDayShort[$dayOfWeek] ?? 'HARI',
                'day_number' => $dayDate->format('d'),
                'full_date' => $dayDateStr,
                'is_today' => $dayDate->isToday(),
                'is_past' => $isPast,
                'is_selected' => $dayDateStr === $selectedDate->toDateString(),
                'has_bookings' => !$isPast && ($hasActiveBookings > 0),
                'bookings_count' => $hasActiveBookings,
            ];
        }

        // Ambil booking spesifik pada hari yang dipilih
        $dayBookings = Booking::with(['tutor.user'])
            ->where('student_id', $user->id)
            ->whereDate('scheduled_date', $selectedDate->toDateString())
            ->orderBy('start_time', 'asc')
            ->get()
            ->map(function ($b) {
                return (object) [
                    'id' => $b->id,
                    'booking_code' => $b->booking_code,
                    'student_id' => $b->student_id,
                    'tutor_id' => $b->tutor_id,
                    'district_id' => $b->district_id,
                    'subject_name' => $b->subject_name,
                    'learning_address' => $b->learning_address,
                    'gmaps_link' => $b->gmaps_link,
                    'scheduled_date' => Carbon::parse($b->scheduled_date)->toDateString(),
                    'start_time' => (string) $b->start_time,
                    'end_time' => (string) $b->end_time,
                    'total_hours' => $b->total_hours,
                    'total_amount' => $b->total_amount,
                    'status' => $b->status,
                    'tutor_name' => $b->tutor?->user?->name ?? 'Tentor',
                    'tutor_phone' => $b->tutor?->user?->phone,
                    'tutor_avatar_full_url' => $b->tutor?->user?->avatar_url ? asset('storage/' . $b->tutor?->user?->avatar_url) : null,
                    'university' => $b->tutor?->university,
                    'major' => $b->tutor?->major,
                ];
            });

        // Bulan & Tahun Label (misal: "November 2026")
        $monthYearLabel = ($indonesianMonths[$selectedDate->month] ?? $selectedDate->format('F')) . ' ' . $selectedDate->year;

        // Tanggal navigasi sebelumnya dan selanjutnya (lompat 7 hari)
        $startOfCurrentWeek = $today->copy()->startOfWeek(Carbon::MONDAY);
        $canGoPrevWeek = $startOfWeek->gt($startOfCurrentWeek);
        $prevWeekDate = $canGoPrevWeek ? $selectedDate->copy()->subDays(7)->toDateString() : null;
        $nextWeekDate = $selectedDate->copy()->addDays(7)->toDateString();

        return Inertia::render('Student/Schedule', [
            'weekDays' => $weekDays,
            'selectedDate' => $selectedDate->toDateString(),
            'monthYearLabel' => $monthYearLabel,
            'canGoPrevWeek' => $canGoPrevWeek,
            'prevWeekDate' => $prevWeekDate,
            'nextWeekDate' => $nextWeekDate,
            'dayBookings' => $dayBookings,
            'totalWeekBookings' => $weekBookings->count(),
        ]);
    }
}
