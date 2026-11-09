<?php

namespace App\Actions\Disputes;

use App\Models\Dispute;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ResolveDisputeAction
{
    public function execute(Dispute $dispute, string $decision, User $admin, ?string $resolutionNote = null): Dispute
    {
        if (!in_array($dispute->status, ['OPEN', 'UNDER_REVIEW'])) {
            throw ValidationException::withMessages([
                'dispute' => 'Sengketa ini sudah diselesaikan atau tidak berstatus aktif.',
            ]);
        }

        if (!in_array($decision, ['REFUND', 'RELEASE'])) {
            throw new \InvalidArgumentException('Keputusan sengketa harus REFUND atau RELEASE.');
        }

        return DB::transaction(function () use ($dispute, $decision, $admin, $resolutionNote) {
            $booking = $dispute->booking;
            $transaction = $booking?->transaction;
            $now = now();

            if ($decision === 'REFUND') {
                $dispute->status = 'RESOLVED_REFUND';
                if ($booking) {
                    $booking->status = 'CANCELLED';
                    $booking->cancelled_by = 'ADMIN';
                    $booking->cancellation_reason = 'Dispute resolved by Admin: ' . ($resolutionNote ?? 'Pengembalian dana 100% disetujui');
                    $booking->refund_amount = $booking->total_amount;
                    $booking->cancellation_fee = 0.00;
                    $booking->cancelled_at = $now;
                    $booking->save();

                    // Kembalikan 100% total dana ke saldo dompet murid
                    if ($booking->student) {
                        $booking->student->increment('wallet_balance', $booking->total_amount);
                    }
                }
                if ($transaction) {
                    $transaction->update([
                        'escrow_status' => 'REFUNDED',
                    ]);
                }
            } elseif ($decision === 'RELEASE') {
                $dispute->status = 'RESOLVED_RELEASE';
                if ($booking) {
                    $booking->status = 'COMPLETED';
                    $booking->student_confirmed_at = $booking->student_confirmed_at ?? $now;
                    $booking->tutor_confirmed_at = $booking->tutor_confirmed_at ?? $now;
                    $booking->save();

                    $tutorProfile = $booking->tutor;
                    if ($tutorProfile) {
                        $tutorProfile->increment('wallet_balance', $booking->tutor_earnings);
                    }
                }
                if ($transaction) {
                    $transaction->update([
                        'escrow_status' => 'DISBURSED',
                        'disbursed_at' => $now,
                    ]);
                }
            }

            $dispute->admin_id = $admin->id;
            $dispute->resolution_note = $resolutionNote;
            $dispute->resolved_at = $now;
            $dispute->save();

            return $dispute->fresh(['booking.student', 'booking.tutor.user', 'raiser', 'admin']);
        });
    }
}
