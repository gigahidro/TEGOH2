<?php

namespace App\Http\Controllers;

use App\Actions\Payouts\ProcessPayoutAction;
use App\Actions\Payouts\RequestPayoutAction;
use App\Actions\Tutors\UpdateAvailabilitySlotsAction;
use App\Models\AvailabilitySlot;
use App\Models\CoverageDistrict;
use App\Models\Payout;
use App\Models\TutorProfile;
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

    public function schedule()
    {
        $tutorProfile = $this->getTutorProfile();

        $existingSlots = AvailabilitySlot::where('tutor_id', $tutorProfile->id)
            ->get()
            ->keyBy('day_of_week');

        // Hari: 0=Minggu, 1=Senin, 2=Selasa, 3=Rabu, 4=Kamis, 5=Jumat, 6=Sabtu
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

        return Inertia::render('Tutor/Schedule', [
            'profile' => $tutorProfile,
            'initialSlots' => $slots,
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
            'hourly_rate' => ['required', 'numeric', 'min:25000', 'max:1000000'],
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
            'hourly_rate' => $validated['hourly_rate'],
            'bio' => $validated['bio'] ?? null,
            'subjects' => $validated['subjects'],
        ];

        if ($request->hasFile('cv_file')) {
            $cvPath = $request->file('cv_file')->store('tutor_cvs', 'public');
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
