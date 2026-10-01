<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Transaction;
use Illuminate\Support\Facades\Log;
use Midtrans\Config;
use Midtrans\Snap;

class MidtransService
{
    public function __construct()
    {
        Config::$serverKey = config('services.midtrans.server_key');
        Config::$clientKey = config('services.midtrans.client_key');
        Config::$isProduction = (bool) config('services.midtrans.is_production', false);
        Config::$isSanitized = (bool) config('services.midtrans.is_sanitized', true);
        Config::$is3ds = (bool) config('services.midtrans.is_3ds', true);
    }

    /**
     * Dapatkan Snap Token untuk sesi bimbingan.
     */
    public function getOrCreateSnapToken(Booking $booking): ?string
    {
        // Pastikan relasi transaction termuat
        $transaction = $booking->transaction;
        if (!$transaction) {
            $transaction = Transaction::create([
                'booking_id' => $booking->id,
                'payment_gateway_ref' => $booking->booking_code,
                'payment_method' => 'MIDTRANS_SNAP',
                'amount' => $booking->total_amount,
                'payment_status' => 'UNPAID',
                'escrow_status' => 'HELD',
            ]);
        }

        // Jika snap_token sudah ada dan valid, gunakan kembali
        if (!empty($transaction->snap_token)) {
            return $transaction->snap_token;
        }

        $serverKey = config('services.midtrans.server_key');
        if (empty($serverKey)) {
            Log::warning('MIDTRANS_SERVER_KEY belum dikonfigurasi di .env.');
            return null;
        }

        $orderId = $booking->booking_code . '-' . substr(str_replace('-', '', $booking->id), 0, 6);

        $params = [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => (int) round($booking->total_amount),
            ],
            'customer_details' => [
                'first_name' => $booking->student ? $booking->student->name : 'Siswa',
                'email' => $booking->student ? $booking->student->email : 'siswa@tegoh.id',
                'phone' => $booking->student?->phone ?? '081234567890',
            ],
            'item_details' => [
                [
                    'id' => 'SESI-' . substr($booking->id, 0, 8),
                    'price' => (int) round($booking->total_amount),
                    'quantity' => 1,
                    'name' => 'Bimbingan ' . mb_substr($booking->subject_name, 0, 40),
                ],
            ],
        ];

        try {
            $snapToken = Snap::getSnapToken($params);

            $transaction->update([
                'snap_token' => $snapToken,
                'payment_gateway_ref' => $orderId,
            ]);

            return $snapToken;
        } catch (\Exception $e) {
            Log::error('Midtrans Snap Token Generation Failed: ' . $e->getMessage(), [
                'booking_id' => $booking->id,
            ]);
            return null;
        }
    }

    /**
     * Validasi Signature Key dari notifikasi webhook Midtrans.
     */
    public function verifySignature(array $payload): bool
    {
        $orderId = $payload['order_id'] ?? '';
        $statusCode = $payload['status_code'] ?? '';
        $grossAmount = $payload['gross_amount'] ?? '';
        $serverKey = config('services.midtrans.server_key');

        if (empty($serverKey)) {
            return false;
        }

        $generatedSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        return hash_equals($generatedSignature, (string) ($payload['signature_key'] ?? ''));
    }

    /**
     * Proses payload webhook notifikasi transaksi dari Midtrans.
     */
    public function handleWebhook(array $payload): array
    {
        $orderId = $payload['order_id'] ?? null;
        $transactionStatus = $payload['transaction_status'] ?? null;
        $fraudStatus = $payload['fraud_status'] ?? null;
        $paymentType = $payload['payment_type'] ?? 'midtrans';

        if (!$orderId) {
            return ['status' => 'error', 'message' => 'Missing order_id'];
        }

        // Cari transaksi berdasarkan payment_gateway_ref atau prefix booking code
        $bookingCodePrefix = explode('-', $orderId)[0];
        $booking = Booking::with('transaction')
            ->where('booking_code', $bookingCodePrefix)
            ->orWhereHas('transaction', function ($q) use ($orderId) {
                $q->where('payment_gateway_ref', $orderId);
            })
            ->first();

        if (!$booking) {
            return ['status' => 'error', 'message' => 'Booking not found for order ' . $orderId];
        }

        $transaction = $booking->transaction;

        // Evaluasi status Midtrans
        if ($transactionStatus === 'capture') {
            if ($fraudStatus === 'challenge') {
                $booking->update(['status' => 'PENDING_PAYMENT']);
            } elseif ($fraudStatus === 'accept') {
                $this->markAsPaid($booking, $transaction, $paymentType);
            }
        } elseif ($transactionStatus === 'settlement') {
            $this->markAsPaid($booking, $transaction, $paymentType);
        } elseif (in_array($transactionStatus, ['cancel', 'deny', 'expire'])) {
            $booking->update(['status' => 'CANCELLED']);
            if ($transaction) {
                $transaction->update([
                    'payment_status' => $transactionStatus === 'expire' ? 'EXPIRED' : 'FAILED',
                ]);
            }
        } elseif ($transactionStatus === 'pending') {
            $booking->update(['status' => 'PENDING_PAYMENT']);
            if ($transaction) {
                $transaction->update(['payment_status' => 'UNPAID']);
            }
        }

        return [
            'status' => 'success',
            'booking_id' => $booking->id,
            'booking_status' => $booking->status,
        ];
    }

    protected function markAsPaid(Booking $booking, ?Transaction $transaction, string $paymentType): void
    {
        $booking->update(['status' => 'PAID']);

        if ($transaction) {
            $transaction->update([
                'payment_status' => 'SETTLED',
                'payment_method' => strtoupper($paymentType),
                'paid_at' => now(),
            ]);
        }
    }
}
