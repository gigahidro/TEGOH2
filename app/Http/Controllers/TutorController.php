<?php

namespace App\Http\Controllers;

use App\Actions\Payouts\ProcessPayoutAction;
use App\Actions\Payouts\RequestPayoutAction;
use App\Actions\Tutors\UpdateAvailabilitySlotsAction;
use App\Models\AvailabilitySlot;
use App\Models\Payout;
use App\Models\TutorProfile;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TutorController extends Controller
{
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
                'is_active' => $slot ? (bool) $slot->is_active : ($dayIndex >= 1 && $dayIndex <= 5), // default aktif Senin-Jumat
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
}
