<?php

namespace App\Actions\Wallet;

use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProcessTopUpAction
{
    public function execute(WalletTransaction $transaction, string $decision, User $adminUser, ?string $note = null): WalletTransaction
    {
        if ($transaction->status !== 'PENDING' || $transaction->type !== 'TOP_UP') {
            throw ValidationException::withMessages([
                'transaction' => 'Transaksi top up ini sudah tidak berstatus PENDING.',
            ]);
        }

        return DB::transaction(function () use ($transaction, $decision, $adminUser, $note) {
            if ($decision === 'APPROVE') {
                $transaction->user->increment('wallet_balance', $transaction->amount);

                $transaction->update([
                    'status' => 'COMPLETED',
                    'approved_by' => $adminUser->id,
                    'approved_at' => now(),
                    'admin_notes' => $note,
                ]);

                // Kirim notifikasi jika ada
                if (class_exists(\App\Notifications\WalletTopUpApprovedNotification::class)) {
                    $transaction->user->notify(new \App\Notifications\WalletTopUpApprovedNotification($transaction));
                }
            } elseif ($decision === 'REJECT') {
                $transaction->update([
                    'status' => 'REJECTED',
                    'approved_by' => $adminUser->id,
                    'approved_at' => now(),
                    'admin_notes' => $note ?? 'Bukti transfer tidak valid atau dana belum masuk.',
                ]);
            } else {
                throw new \InvalidArgumentException('Keputusan proses top up harus APPROVE atau REJECT.');
            }

            return $transaction;
        });
    }
}
