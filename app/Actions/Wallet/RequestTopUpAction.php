<?php

namespace App\Actions\Wallet;

use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Illuminate\Support\Facades\Storage;

class RequestTopUpAction
{
    public function execute(User $user, array $data, ?UploadedFile $proofFile = null): WalletTransaction
    {
        $amount = (float) $data['amount'];

        if ($amount < 10000) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal top up saldo minimal adalah Rp 10.000.',
            ]);
        }

        $proofPath = null;
        if ($proofFile) {
            try {
                // Compress & encode WebP
                $manager = ImageManager::usingDriver(Driver::class);
                $encoded = $manager
                    ->decodePath($proofFile->getRealPath())
                    ->scaleDown(1200, 1200)
                    ->encodeUsingFileExtension('webp', quality: 80);

                $filename = 'wallet_proofs/' . Str::uuid() . '.webp';
                Storage::disk('public')->put($filename, (string) $encoded);

                if (config('filesystems.default') === 'r2') {
                    try {
                        Storage::disk('r2')->put($filename, (string) $encoded);
                    } catch (\Throwable $e) {}
                }

                $proofPath = $filename;
            } catch (\Throwable $e) {
                // Fallback direct store
                $proofPath = $proofFile->store('wallet_proofs', 'public');
            }
        }

        $paymentMethodLabel = match ($data['payment_method'] ?? '') {
            'BANK_BCA' => 'BCA',
            'BANK_MANDIRI' => 'Bank Mandiri',
            'BANK_BRI' => 'BRI',
            'QRIS' => 'QRIS',
            default => $data['payment_method'] ?? 'Transfer Manual',
        };

        $transaction = WalletTransaction::create([
            'user_id' => $user->id,
            'type' => 'TOP_UP',
            'amount' => $amount,
            'status' => 'PENDING',
            'payment_method' => $data['payment_method'] ?? 'BANK_TRANSFER',
            'proof_url' => $proofPath,
            'bank_name' => $data['bank_name'] ?? null,
            'bank_account_number' => $data['bank_account_number'] ?? null,
            'bank_account_name' => $data['bank_account_name'] ?? null,
            'description' => 'Top Up Saldo via ' . $paymentMethodLabel,
        ]);

        app(\App\Services\FcmNotificationService::class)->notifyAdmins(
            eventType: 'WALLET_TOPUP',
            title: 'Permintaan Deposit Baru',
            message: "{$user->name} mengajukan top up Rp " . number_format($amount, 0, ',', '.'),
            extraData: ['transaction_id' => $transaction->id],
        );

        return $transaction;
    }
}
