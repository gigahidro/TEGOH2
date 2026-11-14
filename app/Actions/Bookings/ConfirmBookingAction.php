<?php

namespace App\Actions\Bookings;

use App\Models\Booking;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ConfirmBookingAction
{
    public function execute(Booking $booking, User $user, ?string $pin = null): Booking
    {
        $isStudent = $booking->student_id === $user->id;
        $isTutor = $booking->tutor && $booking->tutor->user_id === $user->id;

        if (!$isStudent && !$isTutor) {
            throw ValidationException::withMessages([
                'booking' => 'Anda tidak memiliki akses konfirmasi untuk sesi ini.',
            ]);
        }

        // Jika tentor mengonfirmasi selesai dengan mencocokkan PIN murid
        if ($isTutor && $pin !== null) {
            if ($booking->checkin_pin !== trim($pin)) {
                throw ValidationException::withMessages([
                    'pin' => 'PIN check-in tidak valid. Silakan minta 6 digit PIN dari murid.',
                ]);
            }
        }

        return DB::transaction(function () use ($booking, $isStudent, $isTutor) {
            $now = now();

            if ($isStudent) {
                $booking->student_confirmed_at = $now;
            }

            if ($isTutor) {
                $booking->tutor_confirmed_at = $now;
                if (!$booking->checked_in_at) {
                    $booking->checked_in_at = $now;
                }
            }

            $booking->save();

            // Jika KEDUA belah pihak sudah mengonfirmasi: Selesai & Rilis Escrow!
            if ($booking->student_confirmed_at !== null && $booking->tutor_confirmed_at !== null) {
                $booking->status = 'COMPLETED';
                $booking->save();

                // 1. Rilis status escrow transaksi menjadi DISBURSED
                if ($booking->transaction) {
                    $booking->transaction->update([
                        'escrow_status' => 'DISBURSED',
                        'disbursed_at' => $now,
                    ]);
                }

                // 2. Tambah wallet_balance tentor secara atomik
                $tutorProfile = $booking->tutor;
                if ($tutorProfile) {
                    $tutorProfile->increment('wallet_balance', $booking->tutor_earnings);

                    if ($tutorProfile->user_id) {
                        WalletTransaction::create([
                            'user_id' => $tutorProfile->user_id,
                            'type' => 'TUTOR_EARNING',
                            'amount' => $booking->tutor_earnings,
                            'status' => 'COMPLETED',
                            'payment_method' => 'WALLET',
                            'reference_id' => (string) $booking->id,
                            'description' => 'Honor Mengajar Sesi #' . $booking->booking_code . ' (' . ($booking->subject_name ?? 'Belajar') . ')',
                        ]);
                    }
                }
            }

            if ($booking->student) {
                $booking->student->notify(new \App\Notifications\BookingConfirmedNotification($booking));
            }

            return $booking;
        });
    }
}
