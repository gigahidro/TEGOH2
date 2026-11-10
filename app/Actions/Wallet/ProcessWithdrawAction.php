<?php

namespace App\Actions\Wallet;

use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProcessWithdrawAction
{
    public function execute(WalletTransaction $transaction, string $decision, User $adminUser, ?string $note = null): WalletTransaction
    {
        if ($transaction->status !== 'PENDING' || $transaction->type !== 'WITHDRAWAL') {
            throw ValidationException::withMessages([
                'transaction' => 'Transaksi penarikan ini sudah tidak berstatus PENDING.',
            ]);
        }

        return DB::transaction(function () use ($transaction, $decision, $adminUser, $note) {
            if ($decision === 'APPROVE') {
                $transaction->update([
                    'status' => 'COMPLETED',
                    'approved_by' => $adminUser->id,
                    'approved_at' => now(),
                    'admin_notes' => $note,
                ]);
            } elseif ($decision === 'REJECT') {
                // Kembalikan saldo ke dompet pengguna karena penarikan ditolak
                $transaction->user->increment('wallet_balance', $transaction->amount);

                $transaction->update([
                    'status' => 'REJECTED',
                    'approved_by' => $adminUser->id,
                    'approved_at' => now(),
                    'admin_notes' => $note ?? 'Penarikan dana dibatalkan / ditolak oleh Admin.',
                ]);
            } else {
                throw new \InvalidArgumentException('Keputusan proses withdraw harus APPROVE atau REJECT.');
            }

            return $transaction;
        });
    }
}
