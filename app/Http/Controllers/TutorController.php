<?php

namespace App\Http\Controllers;

use App\Actions\Payouts\ProcessPayoutAction;
use App\Actions\Payouts\RequestPayoutAction;
use App\Actions\Tutors\UpdateAvailabilitySlotsAction;
use App\Models\AvailabilitySlot;
use App\Models\Booking;
use App\Models\CoverageDistrict;
use App\Models\Payout;
use App\Models\TutorProfile;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;

class TutorController extends Controller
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

    protected function getTutorProfile()
    {
        $user = auth()->user();
        $tutorProfile = TutorProfile::where('user_id', $user->id)->first();

        if (!$tutorProfile) {
            abort(403, 'Anda belum memiliki profil tentor.');
        }

        return $tutorProfile;
    }

    public function schedule(Request $request)
    {
        $tutorProfile = $this->getTutorProfile();

        $selectedDateStr = $request->query('date', Carbon::today()->toDateString());
        try {
            $selectedDate = Carbon::parse($selectedDateStr);
        } catch (\Exception $e) {
            $selectedDate = Carbon::today();
        }

        // Tentukan awal minggu (Senin) dan akhir minggu (Minggu)
        $startOfWeek = $selectedDate->copy()->startOfWeek(Carbon::MONDAY);
        $endOfWeek = $selectedDate->copy()->endOfWeek(Carbon::SUNDAY);

        // Ambil semua booking tentor dalam rentang minggu tersebut untuk penanda dot
        $weekBookings = DB::table('bookings')
            ->join('users', 'bookings.student_id', '=', 'users.id')
            ->where('bookings.tutor_id', $tutorProfile->id)
            ->whereBetween('bookings.scheduled_date', [$startOfWeek->toDateString(), $endOfWeek->toDateString()])
            ->whereIn('bookings.status', ['PAID', 'CONFIRMED', 'CHECKED_IN', 'IN_PROGRESS', 'COMPLETED'])
            ->select('bookings.*', 'users.name as student_name', 'users.avatar_url as student_avatar_url')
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

            $hasBookings = $weekBookings->where('scheduled_date', $dayDateStr)->count();

            $weekDays[] = [
                'day_short' => $indonesianDayShort[$dayOfWeek] ?? 'HARI',
                'day_number' => $dayDate->format('d'),
                'full_date' => $dayDateStr,
                'is_today' => $dayDate->isToday(),
                'is_selected' => $dayDateStr === $selectedDate->toDateString(),
                'has_bookings' => $hasBookings > 0,
                'bookings_count' => $hasBookings,
            ];
        }

        // Ambil booking spesifik pada hari yang dipilih
        $dayBookings = DB::table('bookings')
            ->join('users', 'bookings.student_id', '=', 'users.id')
            ->leftJoin('coverage_districts', 'bookings.district_id', '=', 'coverage_districts.id')
            ->where('bookings.tutor_id', $tutorProfile->id)
            ->where('bookings.scheduled_date', $selectedDate->toDateString())
            ->select(
                'bookings.*',
                'users.name as student_name',
                'users.phone as student_phone',
                'users.avatar_url as student_avatar_url',
                'users.school_name',
                'users.grade',
                'coverage_districts.district_name'
            )
            ->orderBy('bookings.start_time', 'asc')
            ->get()
            ->map(function ($b) {
                $b->checkin_pin = null; // Zero-trust PIN: Tidak diekspos ke antarmuka tentor
                $b->student_avatar_full_url = $b->student_avatar_url ? asset('storage/' . $b->student_avatar_url) : null;
                $b->formatted_time = substr($b->start_time, 0, 5) . ' - ' . substr($b->end_time, 0, 5) . ' WIB';
                return $b;
            });

        // Ambil ketersediaan rutin per hari
        $existingSlots = AvailabilitySlot::where('tutor_id', $tutorProfile->id)
            ->get()
            ->keyBy('day_of_week');

        $dayNames = [
            0 => 'Minggu',
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
        ];

        $slots = [];
        foreach ($dayNames as $dayIndex => $dayName) {
            $slot = $existingSlots->get($dayIndex);
            $slots[] = [
                'day_of_week' => $dayIndex,
                'day_name' => $dayName,
                'start_time' => $slot ? substr($slot->start_time, 0, 5) : '15:00',
                'end_time' => $slot ? substr($slot->end_time, 0, 5) : '20:00',
                'is_active' => $slot ? (bool) $slot->is_active : ($dayIndex >= 1 && $dayIndex <= 5),
            ];
        }

        // Hitung Matrix Ketersediaan untuk hari terpilih (Figma: Availability Matrix)
        $dayOfWeekIndex = $selectedDate->dayOfWeek;
        $activeDaySlots = AvailabilitySlot::where('tutor_id', $tutorProfile->id)
            ->where('day_of_week', $dayOfWeekIndex)
            ->where('is_active', true)
            ->get();

        // Interval jam standar bimbingan belajar tatap muka TEGOH (2 Jam per sesi)
        $timeBlocks = [
            ['id' => 'pagi1',  'start' => '08:00', 'end' => '10:00', 'label' => '08:00 - 10:00', 'period' => 'Pagi'],
            ['id' => 'pagi2',  'start' => '10:00', 'end' => '12:00', 'label' => '10:00 - 12:00', 'period' => 'Pagi'],
            ['id' => 'siang',  'start' => '13:00', 'end' => '15:00', 'label' => '13:00 - 15:00', 'period' => 'Siang'],
            ['id' => 'sore',   'start' => '15:30', 'end' => '17:30', 'label' => '15:30 - 17:30', 'period' => 'Sore'],
            ['id' => 'malam1', 'start' => '18:30', 'end' => '20:30', 'label' => '18:30 - 20:30', 'period' => 'Malam'],
            ['id' => 'malam2', 'start' => '20:30', 'end' => '22:00', 'label' => '20:30 - 22:00', 'period' => 'Malam'],
        ];

        // Bangun Weekly Grid Interaktif untuk 7 Hari
        $dayOrder = [
            1 => ['name' => 'Senin', 'short' => 'SEN'],
            2 => ['name' => 'Selasa', 'short' => 'SEL'],
            3 => ['name' => 'Rabu', 'short' => 'RAB'],
            4 => ['name' => 'Kamis', 'short' => 'KAM'],
            5 => ['name' => 'Jumat', 'short' => 'JUM'],
            6 => ['name' => 'Sabtu', 'short' => 'SAB'],
            0 => ['name' => 'Minggu', 'short' => 'MIN'],
        ];

        $allTutorSlots = AvailabilitySlot::where('tutor_id', $tutorProfile->id)
            ->where('is_active', true)
            ->get();
        $hasAnySavedSlots = $allTutorSlots->isNotEmpty();

        $weeklyGrid = [];
        foreach ($dayOrder as $dayNum => $dayMeta) {
            $daySlotsForTutor = $allTutorSlots->where('day_of_week', $dayNum);

            $blocks = [];
            foreach ($timeBlocks as $tb) {
                $tbStart = $tb['start'] . ':00';
                $tbEnd = $tb['end'] . ':00';

                $isActive = false;
                if ($hasAnySavedSlots) {
                    $isActive = $daySlotsForTutor->contains(function ($s) use ($tbStart, $tbEnd) {
                        return ($s->start_time <= $tbStart && $s->end_time >= $tbEnd)
                            || ($s->start_time == $tbStart);
                    });
                } else {
                    $isWeekday = ($dayNum >= 1 && $dayNum <= 5);
                    $isActive = $isWeekday && in_array($tb['id'], ['sore', 'malam1']);
                }

                $bookedSession = $weekBookings->first(function ($b) use ($dayNum, $tbStart, $tbEnd) {
                    $bookingDayOfWeek = Carbon::parse($b->scheduled_date)->dayOfWeek;
                    return $bookingDayOfWeek == $dayNum &&
                        $b->start_time < $tbEnd &&
                        $b->end_time > $tbStart;
                });

                $blocks[] = [
                    'block_id' => $tb['id'],
                    'label' => $tb['label'],
                    'period' => $tb['period'],
                    'start_time' => $tb['start'],
                    'end_time' => $tb['end'],
                    'is_active' => $isActive,
                    'is_booked' => $bookedSession !== null,
                    'booked_info' => $bookedSession ? [
                        'student_name' => $bookedSession->student_name,
                        'subject_name' => $bookedSession->subject_name,
                        'booking_id' => $bookedSession->id,
                    ] : null,
                ];
            }

            $weeklyGrid[] = [
                'day_of_week' => $dayNum,
                'day_name' => $dayMeta['name'],
                'day_short' => $dayMeta['short'],
                'blocks' => $blocks,
            ];
        }

        $matrix = [];
        foreach ($timeBlocks as $block) {
            $slotStart = $block['start'] . ':00';
            $slotEnd = $block['end'] . ':00';

            // Cek apakah ada booking murid yang bertabrakan dengan block ini
            $bookedSession = $dayBookings->first(function ($b) use ($slotStart, $slotEnd) {
                return $b->start_time < $slotEnd && $b->end_time > $slotStart && in_array($b->status, ['PAID', 'CONFIRMED', 'CHECKED_IN', 'IN_PROGRESS', 'COMPLETED']);
            });

            $isWithinSlot = $activeDaySlots->contains(function ($s) use ($block) {
                $sStart = substr($s->start_time, 0, 5);
                $sEnd = substr($s->end_time, 0, 5);
                return $block['start'] >= $sStart && $block['end'] <= $sEnd;
            });

            if ($bookedSession) {
                $status = 'BOOKED';
                $info = [
                    'student_name' => $bookedSession->student_name,
                    'subject_name' => $bookedSession->subject_name,
                    'booking_id' => $bookedSession->id,
                    'session_status' => $bookedSession->status,
                ];
            } elseif ($isWithinSlot) {
                $status = 'AVAILABLE';
                $info = null;
            } else {
                $status = 'OFF';
                $info = null;
            }

            $matrix[] = [
                'time_label' => $block['label'],
                'start_time' => $block['start'],
                'end_time' => $block['end'],
                'status' => $status,
                'info' => $info,
            ];
        }

        // Label bulan dan tahun
        $monthYearLabel = ($indonesianMonths[$selectedDate->month] ?? $selectedDate->format('F')) . ' ' . $selectedDate->year;
        $prevWeekDate = $selectedDate->copy()->subDays(7)->toDateString();
        $nextWeekDate = $selectedDate->copy()->addDays(7)->toDateString();

        return Inertia::render('Tutor/Schedule', [
            'profile' => $tutorProfile,
            'initialSlots' => $slots,
            'weeklyGrid' => $weeklyGrid,
            'timeBlocks' => $timeBlocks,
            'weekDays' => $weekDays,
            'selectedDate' => $selectedDate->toDateString(),
            'monthYearLabel' => $monthYearLabel,
            'prevWeekDate' => $prevWeekDate,
            'nextWeekDate' => $nextWeekDate,
            'dayBookings' => $dayBookings,
            'dayMatrix' => $matrix,
            'totalWeekBookings' => $weekBookings->count(),
        ]);
    }

    public function updateSchedule(Request $request, UpdateAvailabilitySlotsAction $action)
    {
        $tutorProfile = $this->getTutorProfile();

        $validated = $request->validate([
            'slots' => ['required', 'array', 'min:1'],
            'slots.*.day_of_week' => ['required', 'integer', 'between:0,6'],
            'slots.*.start_time' => ['required', 'string'],
            'slots.*.end_time' => ['required', 'string'],
            'slots.*.is_active' => ['required', 'boolean'],
        ]);

        $action->execute($tutorProfile, $validated['slots']);

        return back()->with('success', 'Jadwal ketersediaan mengajar berhasil disimpan!');
    }

    public function payouts()
    {
        $tutorProfile = $this->getTutorProfile();

        $payouts = Payout::where('tutor_id', $tutorProfile->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return Inertia::render('Tutor/Payouts', [
            'profile' => $tutorProfile,
            'payouts' => $payouts,
        ]);
    }

    public function requestPayout(Request $request, RequestPayoutAction $action)
    {
        $tutorProfile = $this->getTutorProfile();

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:50000'],
            'bank_name' => ['required', 'string', 'max:100'],
            'bank_account_number' => ['required', 'string', 'max:50'],
            'bank_account_name' => ['required', 'string', 'max:150'],
        ], [
            'amount.required' => 'Nominal penarikan wajib diisi.',
            'amount.min' => 'Penarikan dana minimal Rp 50.000.',
            'bank_name.required' => 'Pilih bank tujuan transfer.',
            'bank_account_number.required' => 'Nomor rekening bank wajib diisi.',
            'bank_account_name.required' => 'Nama pemilik rekening wajib diisi.',
        ]);

        $action->execute($tutorProfile, $validated);

        return back()->with('success', 'Pengajuan penarikan dana berhasil dikirim dan sedang ditinjau Admin!');
    }

    public function processPayout(Request $request, $id, ProcessPayoutAction $action)
    {
        $user = auth()->user();
        if ($user->role !== 'ADMIN') {
            abort(403, 'Hanya Admin yang dapat memproses pengajuan penarikan dana.');
        }

        $validated = $request->validate([
            'decision' => ['required', 'in:APPROVE,REJECT'],
            'rejection_note' => ['nullable', 'string', 'max:500'],
        ]);

        $payout = Payout::with('tutor')->findOrFail($id);
        $action->execute($payout, $validated['decision'], $validated['rejection_note'] ?? null);

        return back()->with('success', 'Status pengajuan penarikan dana berhasil diperbarui!');
    }

    /**
     * Tampilkan halaman pengaturan tentor (Mapel, Zonasi Ajar, Tarif, CV)
     */
    public function settings()
    {
        $tutorProfile = $this->getTutorProfile();

        $selectedDistrictIds = DB::table('tutor_coverage_areas')
            ->where('tutor_id', $tutorProfile->id)
            ->pluck('district_id')
            ->map(fn($id) => (int)$id)
            ->toArray();

        $districts = CoverageDistrict::where('is_active', true)
            ->orderBy('city')
            ->orderBy('district_name')
            ->get(['id', 'city', 'district_name']);

        $tutorProfile->cv_full_url = $tutorProfile->cv_url ? asset('storage/' . $tutorProfile->cv_url) : null;

        return Inertia::render('Tutor/Settings', [
            'profile' => $tutorProfile,
            'selectedDistrictIds' => $selectedDistrictIds,
            'districts' => $districts,
            'availableSubjects' => $this->availableSubjects,
        ]);
    }

    /**
     * Simpan perubahan pengaturan profil tentor, zonasi, mapel
     */
    public function updateSettings(Request $request)
    {
        $tutorProfile = $this->getTutorProfile();

        $validated = $request->validate([
            'hourly_rate' => ['nullable', 'numeric'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'subjects' => ['required', 'array', 'min:1'],
            'subjects.*' => ['string', 'max:100'],
            'coverage_district_ids' => ['required', 'array', 'min:1'],
            'coverage_district_ids.*' => ['exists:coverage_districts,id'],
            'cv_file' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
        ], [
            'subjects.required' => 'Pilih minimal satu mata pelajaran.',
            'coverage_district_ids.required' => 'Pilih minimal satu wilayah zonasi ajar.',
            'cv_file.mimes' => 'File CV harus berupa format PDF.',
        ]);

        $dataToUpdate = [
            'hourly_rate' => 50000.00, // Standar honor mengajar TEGOH: Rp 50.000 / jam
            'bio' => $validated['bio'] ?? null,
            'subjects' => $validated['subjects'],
        ];

        if ($request->hasFile('cv_file')) {
            $disk = config('filesystems.default', 'public');
            $cvPath = $request->file('cv_file')->store('tutor_cvs', $disk);
            $dataToUpdate['cv_url'] = $cvPath;
            $dataToUpdate['verification_status'] = 'PENDING'; // Butuh verifikasi ulang jika upload CV baru
        }

        $tutorProfile->update($dataToUpdate);

        // Sync zonasi ajar
        DB::table('tutor_coverage_areas')->where('tutor_id', $tutorProfile->id)->delete();
        foreach ($validated['coverage_district_ids'] as $districtId) {
            DB::table('tutor_coverage_areas')->insert([
                'id' => (string) Str::uuid(),
                'tutor_id' => $tutorProfile->id,
                'district_id' => $districtId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return back()->with('success', 'Pengaturan profil, mata pelajaran, dan zonasi ajar berhasil diperbarui!');
    }
}
