<?php

namespace App\Actions\Bookings;

use App\Models\Booking;
use App\Models\User;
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

        $booking->update([
            'status' => 'IN_PROGRESS',
            'checked_in_at' => now(),
        ]);

        return $booking;
    }
}
