<?php

namespace App\Actions\Disputes;

use App\Models\Booking;
use App\Models\Dispute;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RaiseDisputeAction
{
    public function execute(Booking $booking, User $user, string $reason): Dispute
    {
        $isStudent = $booking->student_id === $user->id;
        $isTutor = $booking->tutor && $booking->tutor->user_id === $user->id;

        if (!$isStudent && !$isTutor) {
            throw ValidationException::withMessages([
                'booking' => 'Anda tidak memiliki akses untuk mengajukan sengketa pada sesi ini.',
            ]);
        }

        if ($booking->dispute()->exists()) {
            throw ValidationException::withMessages([
                'booking' => 'Sengketa sudah pernah diajukan untuk sesi ini.',
            ]);
        }

        if (!in_array($booking->status, ['PAID', 'CONFIRMED_BY_TUTOR', 'IN_PROGRESS', 'COMPLETED'])) {
            throw ValidationException::withMessages([
                'status' => 'Status sesi tidak memungkinkan untuk mengajukan sengketa.',
            ]);
        }

        return DB::transaction(function () use ($booking, $user, $reason) {
            $dispute = Dispute::create([
                'booking_id' => $booking->id,
                'raised_by' => $user->id,
                'reason' => $reason,
                'status' => 'OPEN',
            ]);

            $booking->update([
                'status' => 'DISPUTED',
            ]);

            if ($booking->transaction) {
                $booking->transaction->update([
                    'escrow_status' => 'HELD',
                ]);
            }

            $booking->loadMissing(['student', 'tutor.user']);
            $isStudent = $booking->student_id === $user->id;
            $targetUser = $isStudent ? ($booking->tutor?->user) : $booking->student;
            if ($targetUser) {
                $targetUser->notify(new \App\Notifications\DisputeNotification($booking));
            }

            $admins = User::where('role', 'ADMIN')->get();
            foreach ($admins as $admin) {
                $admin->notify(new \App\Notifications\DisputeNotification($booking));
            }

            app(\App\Services\FcmNotificationService::class)->notifyAdmins(
                eventType: 'DISPUTE_RAISED',
                title: 'Laporan Sengketa Baru',
                message: "Sengketa diajukan untuk sesi {$booking->booking_code}.",
                extraData: ['booking_id' => $booking->id],
                persistDatabase: false,
            );

            return $dispute;
        });
    }
}
