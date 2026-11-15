<?php

namespace App\Actions\Bookings;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class RejectRescheduleAction
{
    /**
     * Menolak pengajuan jadwal ulang (Reschedule) oleh pihak lawan.
     */
    public function execute(Booking $booking, User $user): Booking
    {
        if (!$booking->relationLoaded('tutor')) {
            $booking->load('tutor');
        }

        $isStudent = $booking->student_id === $user->id;
        $isTutor = $booking->tutor && $booking->tutor->user_id === $user->id;

        if (!$isStudent && !$isTutor) {
            abort(403, 'Anda tidak memiliki hak untuk memproses penolakan jadwal ulang pada pesanan ini.');
        }

        if ($booking->reschedule_status !== 'PENDING_APPROVAL') {
            throw ValidationException::withMessages([
                'reschedule' => 'Tidak ada pengajuan jadwal ulang yang menunggu persetujuan.',
            ]);
        }

        // Pihak penolak harus merupakan pihak lawan
        if ($booking->reschedule_requested_by === 'STUDENT' && !$isTutor) {
            throw ValidationException::withMessages([
                'reschedule' => 'Penolakan jadwal ulang hanya dapat dilakukan oleh pihak tentor.',
            ]);
        }

        if ($booking->reschedule_requested_by === 'TUTOR' && !$isStudent) {
            throw ValidationException::withMessages([
                'reschedule' => 'Penolakan jadwal ulang hanya dapat dilakukan oleh pihak murid.',
            ]);
        }

        // Jadwal utama tetap tidak berubah, hanya status reschedule diubah menjadi REJECTED
        $booking->update([
            'reschedule_status' => 'REJECTED',
            'reschedule_responded_at' => now(),
        ]);

        return $booking->refresh();
    }
}
