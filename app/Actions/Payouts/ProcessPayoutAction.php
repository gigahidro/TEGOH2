<?php

namespace App\Actions\Payouts;

use App\Models\Payout;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProcessPayoutAction
{
    public function execute(
        Payout $payout,
        string $decision,
        ?string $rejectionNote = null,
        ?string $proofUrl = null,
        ?string $referenceNumber = null
    ): Payout {
        if ($payout->status !== 'PENDING') {
            throw ValidationException::withMessages([
                'payout' => 'Pengajuan penarikan dana ini sudah tidak berstatus PENDING.',
            ]);
        }

        return DB::transaction(function () use ($payout, $decision, $rejectionNote, $proofUrl, $referenceNumber) {
            $tutorProfile = $payout->tutor;

            if ($decision === 'APPROVE') {
                if ((float) $tutorProfile->wallet_balance < (float) $payout->amount) {
                    throw ValidationException::withMessages([
                        'payout' => 'Saldo dompet tentor tidak mencukupi untuk menyelesaikan pencairan.',
                    ]);
                }

                // Potong saldo dompet tentor
                $tutorProfile->decrement('wallet_balance', $payout->amount);

                $updateData = [
                    'status' => 'COMPLETED',
                    'processed_at' => now(),
                ];

                if ($proofUrl) {
                    $updateData['proof_url'] = $proofUrl;
                }
                if ($referenceNumber) {
                    $updateData['reference_number'] = $referenceNumber;
                }

                $payout->update($updateData);

                $payout->loadMissing('tutor.user');
                if ($payout->tutor?->user) {
                    $payout->tutor->user->notify(new \App\Notifications\PayoutApprovedNotification($payout));
                }
            } elseif ($decision === 'REJECT') {
                $payout->update([
                    'status' => 'REJECTED',
                    'rejection_note' => $rejectionNote ?? 'Pengajuan penarikan dana ditolak oleh Admin.',
                    'processed_at' => now(),
                ]);
            } else {
                throw new \InvalidArgumentException('Keputusan proses payout harus APPROVE atau REJECT.');
            }

            return $payout;
        });
    }
}
