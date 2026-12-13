<?php

namespace App\Actions\Payouts;

use App\Models\Payout;
use App\Models\TutorProfile;
use Illuminate\Validation\ValidationException;

class RequestPayoutAction
{
    public function execute(TutorProfile $tutorProfile, array $data): Payout
    {
        $amount = (float) $data['amount'];
        $walletBalance = (float) $tutorProfile->wallet_balance;

        if ($amount < 50000) {
            throw ValidationException::withMessages([
                'amount' => 'Jumlah penarikan minimal adalah Rp 50.000.',
            ]);
        }

        if ($amount > $walletBalance) {
            throw ValidationException::withMessages([
                'amount' => 'Saldo dompet tidak mencukupi untuk melakukan penarikan sebesar Rp ' . number_format($amount, 0, ',', '.') . '.',
            ]);
        }

        // Cek apakah ada pengajuan payout yang masih PENDING
        $hasPending = Payout::where('tutor_id', $tutorProfile->id)
            ->where('status', 'PENDING')
            ->exists();

        if ($hasPending) {
            throw ValidationException::withMessages([
                'amount' => 'Anda masih memiliki pengajuan penarikan dana yang sedang diproses. Mohon tunggu hingga proses selesai.',
            ]);
        }

        $payout = Payout::create([
            'tutor_id' => $tutorProfile->id,
            'amount' => $amount,
            'bank_name' => $data['bank_name'],
            'bank_account_number' => $data['bank_account_number'],
            'bank_account_name' => $data['bank_account_name'],
            'status' => 'PENDING',
            'requested_at' => now(),
        ]);

        $tutorName = $tutorProfile->user?->name ?? 'Tentor';
        app(\App\Services\FcmNotificationService::class)->notifyAdmins(
            eventType: 'PAYOUT_REQUESTED',
            title: 'Pengajuan Payout Tentor',
            message: "{$tutorName} mengajukan pencairan Rp " . number_format($amount, 0, ',', '.'),
            extraData: ['payout_id' => $payout->id],
        );

        return $payout;
    }
}
