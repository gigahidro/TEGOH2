<?php

namespace App\Actions\Bookings;

use App\Models\Booking;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class RequestRescheduleAction
{
    /**
     * Mengajukan jadwal ulang (Reschedule) untuk sesi bimbingan.
     */
    public function execute(Booking $booking, User $user, array $data): Booking
    {
        if (!$booking->relationLoaded('tutor')) {
            $booking->load('tutor');
        }

        $isStudent = $booking->student_id === $user->id;
        $isTutor = $booking->tutor && $booking->tutor->user_id === $user->id;

        if (!$isStudent && !$isTutor) {
            abort(403, 'Anda tidak memiliki hak untuk mengajukan jadwal ulang pada pesanan ini.');
        }

        if (!in_array($booking->status, ['PAID', 'CONFIRMED_BY_TUTOR'])) {
            throw ValidationException::withMessages([
                'booking' => 'Jadwal ulang hanya dapat diajukan untuk pesanan yang berstatus Sudah Dibayar (PAID) atau Dikonfirmasi Tentor (CONFIRMED_BY_TUTOR).',
            ]);
        }

        if ($booking->reschedule_status === 'PENDING_APPROVAL') {
            throw ValidationException::withMessages([
                'reschedule' => 'Pengajuan jadwal ulang sebelumnya masih menunggu persetujuan.',
            ]);
        }

        // Aturan Jendela Waktu (H-2 Jam): Sesi bimbingan saat ini harus berjarak minimal 2 jam di masa depan
        $currentScheduledDate = $booking->scheduled_date instanceof Carbon
            ? $booking->scheduled_date->format('Y-m-d')
            : Carbon::parse($booking->scheduled_date)->format('Y-m-d');
        $currentSessionStart = Carbon::parse("{$currentScheduledDate} {$booking->start_time}");

        if ($currentSessionStart->diffInMinutes(now(), false) > -120) {
            throw ValidationException::withMessages([
                'reschedule' => 'Jadwal ulang mandiri hanya dapat diajukan maksimal 2 jam sebelum sesi dimulai. Silakan hubungi admin atau diskusikan via chat.',
            ]);
        }

        // Validasi jadwal baru yang diajukan
        $proposedDate = Carbon::parse($data['proposed_date'])->format('Y-m-d');
        $proposedStartTime = Carbon::parse($data['proposed_start_time'])->format('H:i:s');
        $proposedStartDateTime = Carbon::parse("{$proposedDate} {$proposedStartTime}");

        if ($proposedStartDateTime->lte(now()->addHours(2))) {
            throw ValidationException::withMessages([
                'proposed_start_time' => 'Jadwal baru yang diajukan harus berjarak minimal 2 jam dari sekarang.',
            ]);
        }

        // Hitung waktu selesai berdasarkan durasi sesi awal (total_hours)
        $totalHours = (float) $booking->total_hours;
        $proposedEndTime = Carbon::parse($proposedStartTime)->addMinutes((int) round($totalHours * 60))->format('H:i:s');

        // Cek bentrok (overlap) jadwal tentor pada tanggal & jam baru tersebut dengan booking lain yang aktif
        $hasOverlap = Booking::where('tutor_id', $booking->tutor_id)
            ->where('id', '!=', $booking->id)
            ->whereDate('scheduled_date', $proposedDate)
            ->whereIn('status', ['PAID', 'CONFIRMED_BY_TUTOR', 'IN_PROGRESS', 'PENDING_PAYMENT'])
            ->where(function ($query) use ($proposedStartTime, $proposedEndTime) {
                $query->where('start_time', '<', $proposedEndTime)
                      ->where('end_time', '>', $proposedStartTime);
            })
            ->exists();

        if ($hasOverlap) {
            throw ValidationException::withMessages([
                'proposed_start_time' => 'Tentor sudah memiliki jadwal lain pada jam tersebut. Silakan pilih jadwal lain.',
            ]);
        }

        $requestedBy = $isStudent ? 'STUDENT' : 'TUTOR';

        $booking->update([
            'reschedule_status' => 'PENDING_APPROVAL',
            'reschedule_requested_by' => $requestedBy,
            'reschedule_reason' => $data['reason'] ?? null,
            'reschedule_proposed_date' => $proposedDate,
            'reschedule_proposed_start_time' => $proposedStartTime,
            'reschedule_proposed_end_time' => $proposedEndTime,
            'reschedule_requested_at' => now(),
        ]);

        return $booking->refresh();
    }
}
