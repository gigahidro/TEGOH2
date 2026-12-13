<?php

namespace App\Actions\Wallet;

use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RequestWithdrawAction
{
    public function execute(User $user, array $data): WalletTransaction
    {
        $amount = (float) $data['amount'];
        $walletBalance = (float) $user->wallet_balance;

        if ($amount < 50000) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal penarikan saldo minimal adalah Rp 50.000.',
            ]);
        }

        if ($amount > $walletBalance) {
            throw ValidationException::withMessages([
                'amount' => 'Saldo dompet Anda (Rp ' . number_format($walletBalance, 0, ',', '.') . ') tidak mencukupi untuk melakukan penarikan sebesar Rp ' . number_format($amount, 0, ',', '.') . '.',
            ]);
        }

        // Cek apakah ada penarikan yang masih PENDING
        $hasPending = WalletTransaction::where('user_id', $user->id)
            ->where('type', 'WITHDRAWAL')
            ->where('status', 'PENDING')
            ->exists();

        if ($hasPending) {
            throw ValidationException::withMessages([
                'amount' => 'Anda masih memiliki pengajuan penarikan dana yang sedang diproses. Mohon tunggu hingga selesai.',
            ]);
        }

        $transaction = DB::transaction(function () use ($user, $amount, $data) {
            // Potong saldo segera untuk menghindari double-spend
            $user->decrement('wallet_balance', $amount);

            return WalletTransaction::create([
                'user_id' => $user->id,
                'type' => 'WITHDRAWAL',
                'amount' => $amount,
                'status' => 'PENDING',
                'payment_method' => 'BANK_TRANSFER',
                'bank_name' => $data['bank_name'],
                'bank_account_number' => $data['bank_account_number'],
                'bank_account_name' => $data['bank_account_name'],
                'description' => 'Tarik Saldo ke ' . $data['bank_name'] . ' ' . $data['bank_account_number'] . ' a.n ' . $data['bank_account_name'],
            ]);
        });

        app(\App\Services\FcmNotificationService::class)->notifyAdmins(
            eventType: 'WALLET_WITHDRAW',
            title: 'Permintaan Tarik Saldo',
            message: "{$user->name} mengajukan tarik saldo Rp " . number_format($amount, 0, ',', '.'),
            extraData: ['transaction_id' => $transaction->id],
        );

        return $transaction;
    }
}
