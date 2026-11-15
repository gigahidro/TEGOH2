<?php

namespace App\Actions\Bookings;

use App\Models\Booking;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class CheckinBookingAction
{
    public function execute(Booking $booking, User $tutorUser): Booking
    {
        if ($booking->tutor && $booking->tutor->user_id !== $tutorUser->id) {
            throw ValidationException::withMessages([
                'booking' => 'Anda tidak memiliki hak untuk melakukan check-in pada sesi ini.',
            ]);
        }

        if (!in_array($booking->status, ['PAID', 'CONFIRMED_BY_TUTOR'])) {
            throw ValidationException::withMessages([
                'booking' => 'Sesi belum dibayar atau sudah tidak aktif untuk check-in.',
            ]);
        }

        $now = now();
        $dateStr = $booking->scheduled_date instanceof \DateTimeInterface
            ? $booking->scheduled_date->format('Y-m-d')
            : Carbon::parse($booking->scheduled_date)->format('Y-m-d');

        $sessionStart = Carbon::parse("{$dateStr} {$booking->start_time}");
        $sessionEnd = Carbon::parse("{$dateStr} {$booking->end_time}");
        $earliestCheckin = $sessionStart->copy()->subMinutes(45);
        $latestCheckin = $sessionEnd->copy()->addMinutes(60);

        if ($now->lt($earliestCheckin)) {
            throw ValidationException::withMessages([
                'booking' => 'Check-in kedatangan hanya dapat dilakukan maksimal 45 menit sebelum sesi bimbingan dimulai.',
            ]);
        }

        if ($now->gt($latestCheckin)) {
            throw ValidationException::withMessages([
                'booking' => 'Waktu pelaksanaan sesi bimbingan ini telah berakhir.',
            ]);
        }

        $booking->update([
            'status' => 'IN_PROGRESS',
            'checked_in_at' => now(),
        ]);

        return $booking;
    }
}
