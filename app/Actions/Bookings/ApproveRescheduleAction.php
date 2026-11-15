<?php

namespace App\Actions\Bookings;

use App\Models\Booking;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ApproveRescheduleAction
{
    /**
     * Menyetujui pengajuan jadwal ulang (Reschedule) oleh pihak lawan.
     */
    public function execute(Booking $booking, User $user): Booking
    {
        if (!$booking->relationLoaded('tutor')) {
            $booking->load('tutor');
        }

        $isStudent = $booking->student_id === $user->id;
        $isTutor = $booking->tutor && $booking->tutor->user_id === $user->id;

        if (!$isStudent && !$isTutor) {
            abort(403, 'Anda tidak memiliki hak untuk memproses persetujuan jadwal ulang pada pesanan ini.');
        }

        if ($booking->reschedule_status !== 'PENDING_APPROVAL') {
            throw ValidationException::withMessages([
                'reschedule' => 'Tidak ada pengajuan jadwal ulang yang menunggu persetujuan.',
            ]);
        }

        // Pihak penyetuju harus merupakan pihak lawan
        if ($booking->reschedule_requested_by === 'STUDENT' && !$isTutor) {
            throw ValidationException::withMessages([
                'reschedule' => 'Persetujuan jadwal ulang hanya dapat dilakukan oleh pihak tentor.',
            ]);
        }

        if ($booking->reschedule_requested_by === 'TUTOR' && !$isStudent) {
            throw ValidationException::withMessages([
                'reschedule' => 'Persetujuan jadwal ulang hanya dapat dilakukan oleh pihak murid.',
            ]);
        }

        // Cek ulang potensi bentrok jadwal tentor
        $proposedDate = $booking->reschedule_proposed_date instanceof Carbon
            ? $booking->reschedule_proposed_date->format('Y-m-d')
            : Carbon::parse($booking->reschedule_proposed_date)->format('Y-m-d');
        $proposedStartTime = $booking->reschedule_proposed_start_time;
        $proposedEndTime = $booking->reschedule_proposed_end_time;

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
                'reschedule' => 'Tentor sudah memiliki jadwal lain pada jam tersebut. Silakan pilih jadwal lain.',
            ]);
        }

        DB::transaction(function () use ($booking, $proposedDate, $proposedStartTime, $proposedEndTime) {
            $booking->update([
                'scheduled_date' => $proposedDate,
                'start_time' => $proposedStartTime,
                'end_time' => $proposedEndTime,
                'reschedule_status' => 'APPROVED',
                'reschedule_responded_at' => now(),
            ]);

            // Pastikan dana escrow di transaksi tetap HELD
            if ($booking->transaction && $booking->transaction->escrow_status !== 'HELD') {
                $booking->transaction->update([
                    'escrow_status' => 'HELD',
                ]);
            }
        });

        return $booking->refresh();
    }
}
