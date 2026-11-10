<?php

namespace App\Actions\Bookings;

use App\Models\Booking;
use App\Models\User;
use App\Models\WalletTransaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CancelBookingAction
{
    /**
     * Pembatalan oleh Murid (Student Self-Service Cancellation)
     */
    public function cancelByStudent(Booking $booking, User $student, ?string $reason = null): array
    {
        if ($booking->student_id !== $student->id) {
            abort(403, 'Hanya murid pembuat pesanan yang dapat membatalkan pesanan ini.');
        }

        if (in_array($booking->status, ['COMPLETED', 'CANCELLED', 'DISPUTED'])) {
            throw ValidationException::withMessages([
                'booking' => 'Pesanan dengan status ' . $booking->status . ' tidak dapat dibatalkan.',
            ]);
        }

        $now = now();

        // 1. Kasus PENDING_PAYMENT: Pembatalan gratis seketika
        if ($booking->status === 'PENDING_PAYMENT') {
            return DB::transaction(function () use ($booking, $reason, $now) {
                $booking->status = 'CANCELLED';
                $booking->cancelled_by = 'STUDENT';
                $booking->cancellation_reason = $reason ?? 'Dibatalkan oleh murid sebelum pembayaran';
                $booking->cancellation_fee = 0.00;
                $booking->refund_amount = 0.00;
                $booking->cancelled_at = $now;
                $booking->save();

                if ($booking->transaction) {
                    $booking->transaction->update([
                        'payment_status' => 'CANCELLED',
                    ]);
                }

                return [
                    'refund_amount' => 0.00,
                    'cancellation_fee' => 0.00,
                    'tutor_compensation' => 0.00,
                    'message' => 'Pesanan berhasil dibatalkan. Slot jadwal tentor telah dibebaskan kembali.',
                ];
            });
        }

        // 2. Kasus PAID / CONFIRMED_BY_TUTOR: Terapkan Jendela Waktu (Time Windows)
        $sessionStart = Carbon::parse($booking->scheduled_date->format('Y-m-d') . ' ' . $booking->start_time);
        $diffMinutes = $now->diffInMinutes($sessionStart, false);
        $diffHours = $diffMinutes / 60.0;

        // < 2 Jam sebelum sesi: Pembatalan mandiri dikunci, wajib gunakan alur dispute
        if ($diffHours < 2.0) {
            throw ValidationException::withMessages([
                'cancellation' => 'Pembatalan mandiri tidak dapat dilakukan dalam kurun waktu kurang dari 2 jam sebelum sesi (H-2 Jam). Silakan hubungi admin atau ajukan Sengketa (Dispute) jika terdapat kondisi darurat/kahar.',
            ]);
        }

        return DB::transaction(function () use ($booking, $student, $reason, $diffHours, $now) {
            $tutorEarnings = (float) $booking->tutor_earnings;
            $platformFee = (float) $booking->platform_fee;
            
            if ($diffHours >= 24.0) {
                // > 24 Jam: 100% Honor Tentor dikembalikan ke dompet murid. Biaya platform ditahan.
                $refundAmount = $tutorEarnings;
                $cancellationFee = $platformFee;
                $tutorCompensation = 0.00;
                $message = 'Pesanan berhasil dibatalkan. 100% honor tentor (Rp ' . number_format($refundAmount, 0, ',', '.') . ') telah dikembalikan ke saldo dompet Anda.';
            } else {
                // 2 Jam s.d. 24 Jam: 50% Honor Tentor dikembalikan ke dompet murid, 50% masuk ke dompet tentor sebagai kompensasi. Biaya platform ditahan.
                $refundAmount = round($tutorEarnings * 0.5, 2);
                $tutorCompensation = round($tutorEarnings * 0.5, 2);
                $cancellationFee = $platformFee + $tutorCompensation;
                $message = 'Pesanan dibatalkan (H-2 s.d. H-24 jam). 50% honor tentor (Rp ' . number_format($refundAmount, 0, ',', '.') . ') dikembalikan ke dompet Anda, dan 50% (Rp ' . number_format($tutorCompensation, 0, ',', '.') . ') diberikan kepada tentor sebagai kompensasi.';
                
                // Tambah kompensasi ke wallet tentor
                if ($booking->tutor) {
                    $booking->tutor->increment('wallet_balance', $tutorCompensation);

                    if ($booking->tutor->user_id) {
                        WalletTransaction::create([
                            'user_id' => $booking->tutor->user_id,
                            'type' => 'TUTOR_COMPENSATION',
                            'amount' => $tutorCompensation,
                            'status' => 'COMPLETED',
                            'payment_method' => 'WALLET',
                            'reference_id' => (string) $booking->id,
                            'description' => 'Kompensasi Pembatalan Sesi #' . $booking->booking_code,
                        ]);
                    }
                }
            }

            // Kembalikan dana ke dompet murid
            $student->increment('wallet_balance', $refundAmount);

            if ($refundAmount > 0) {
                WalletTransaction::create([
                    'user_id' => $student->id,
                    'type' => 'BOOKING_REFUND',
                    'amount' => $refundAmount,
                    'status' => 'COMPLETED',
                    'payment_method' => 'WALLET',
                    'reference_id' => (string) $booking->id,
                    'description' => 'Pengembalian Dana Pembatalan Sesi #' . $booking->booking_code,
                ]);
            }

            // Update status booking
            $booking->status = 'CANCELLED';
            $booking->cancelled_by = 'STUDENT';
            $booking->cancellation_reason = $reason ?? 'Dibatalkan oleh murid melalui antarmuka mandiri';
            $booking->cancellation_fee = $cancellationFee;
            $booking->refund_amount = $refundAmount;
            $booking->cancelled_at = $now;
            $booking->save();

            // Update transaksi escrow
            if ($booking->transaction) {
                $booking->transaction->update([
                    'escrow_status' => 'REFUNDED',
                ]);
            }

            return [
                'refund_amount' => $refundAmount,
                'cancellation_fee' => $cancellationFee,
                'tutor_compensation' => $tutorCompensation,
                'message' => $message,
            ];
        });
    }

    /**
     * Pembatalan Darurat oleh Tentor (Tutor Emergency Cancellation)
     */
    public function cancelByTutor(Booking $booking, User $tutorUser, string $reason): array
    {
        $tutorProfile = $tutorUser->tutorProfile;
        if (!$tutorProfile || $booking->tutor_id !== $tutorProfile->id) {
            throw ValidationException::withMessages([
                'booking' => 'Hanya tentor yang bersangkutan yang dapat membatalkan pesanan ini.',
            ]);
        }

        if (in_array($booking->status, ['COMPLETED', 'CANCELLED', 'DISPUTED'])) {
            throw ValidationException::withMessages([
                'booking' => 'Sesi bimbingan dengan status ' . $booking->status . ' tidak dapat dibatalkan.',
            ]);
        }

        if (empty(trim($reason))) {
            throw ValidationException::withMessages([
                'cancellation_reason' => 'Alasan pembatalan darurat wajib diisi oleh tentor.',
            ]);
        }

        $now = now();

        return DB::transaction(function () use ($booking, $tutorProfile, $reason, $now) {
            $totalAmount = (float) $booking->total_amount;

            // Jika pesanan sudah dibayar (PAID / CONFIRMED_BY_TUTOR / IN_PROGRESS), kembalikan 100% PENUH (Rp 60.000/jam) ke dompet murid
            if (in_array($booking->status, ['PAID', 'CONFIRMED_BY_TUTOR', 'IN_PROGRESS'])) {
                if ($booking->student) {
                    $booking->student->increment('wallet_balance', $totalAmount);

                    WalletTransaction::create([
                        'user_id' => $booking->student->id,
                        'type' => 'BOOKING_REFUND',
                        'amount' => $totalAmount,
                        'status' => 'COMPLETED',
                        'payment_method' => 'WALLET',
                        'reference_id' => (string) $booking->id,
                        'description' => 'Pengembalian Dana 100% Pembatalan oleh Tentor #' . $booking->booking_code,
                    ]);
                }

                if ($booking->transaction) {
                    $booking->transaction->update([
                        'escrow_status' => 'REFUNDED',
                    ]);
                }
                $refundAmount = $totalAmount;
            } else {
                $refundAmount = 0.00;
                if ($booking->transaction) {
                    $booking->transaction->update([
                        'payment_status' => 'CANCELLED',
                    ]);
                }
            }

            $booking->status = 'CANCELLED';
            $booking->cancelled_by = 'TUTOR';
            $booking->cancellation_reason = $reason;
            $booking->cancellation_fee = 0.00;
            $booking->refund_amount = $refundAmount;
            $booking->cancelled_at = $now;
            $booking->save();

            // Cek frekuensi pembatalan tentor dalam 30 hari terakhir
            $recentCancelCount = Booking::where('tutor_id', $tutorProfile->id)
                ->where('cancelled_by', 'TUTOR')
                ->where('cancelled_at', '>=', $now->copy()->subDays(30))
                ->count();

            $warning = null;
            if ($recentCancelCount > 1) {
                $warning = 'Perhatian: Anda telah melakukan pembatalan darurat sebanyak ' . $recentCancelCount . ' kali dalam 30 hari terakhir. Pembatalan berulang dapat mempengaruhi prioritas akun Anda.';
            }

            return [
                'refund_amount' => $refundAmount,
                'recent_cancel_count' => $recentCancelCount,
                'warning' => $warning,
                'message' => 'Sesi bimbingan berhasil dibatalkan. 100% dana (Rp ' . number_format($refundAmount, 0, ',', '.') . ') telah dikembalikan ke saldo dompet murid.',
            ];
        });
    }

    /**
     * Hitung preview konsekuensi pembatalan saat murid membuka modal pembatalan
     */
    public function previewStudentCancellation(Booking $booking): array
    {
        if ($booking->status === 'PENDING_PAYMENT') {
            return [
                'can_cancel' => true,
                'requires_dispute' => false,
                'refund_amount' => 0.00,
                'platform_fee_retained' => 0.00,
                'tutor_compensation' => 0.00,
                'window_label' => 'Sebelum Pembayaran',
                'description' => 'Pesanan belum dibayar. Pembatalan bebas biaya dan slot tentor akan langsung dibebaskan.',
            ];
        }

        $now = now();
        $sessionStart = Carbon::parse($booking->scheduled_date->format('Y-m-d') . ' ' . $booking->start_time);
        $diffMinutes = $now->diffInMinutes($sessionStart, false);
        $diffHours = $diffMinutes / 60.0;

        $tutorEarnings = (float) $booking->tutor_earnings;
        $platformFee = (float) $booking->platform_fee;

        if ($diffHours < 2.0) {
            return [
                'can_cancel' => false,
                'requires_dispute' => true,
                'refund_amount' => 0.00,
                'platform_fee_retained' => 0.00,
                'tutor_compensation' => 0.00,
                'window_label' => '< 2 Jam Sebelum Sesi (Terkunci)',
                'description' => 'Pembatalan mandiri dikunci karena sesi dimulai dalam waktu kurang dari 2 jam. Silakan ajukan Dispute jika ada kondisi kahar.',
            ];
        }

        if ($diffHours >= 24.0) {
            return [
                'can_cancel' => true,
                'requires_dispute' => false,
                'refund_amount' => $tutorEarnings,
                'platform_fee_retained' => $platformFee,
                'tutor_compensation' => 0.00,
                'window_label' => '> 24 Jam Sebelum Sesi (Refund 100% Honor Tentor)',
                'description' => '100% honor tentor (Rp ' . number_format($tutorEarnings, 0, ',', '.') . ') akan dikembalikan ke saldo dompet Anda. Biaya platform (Rp ' . number_format($platformFee, 0, ',', '.') . ') dialihkan sebagai biaya administrasi.',
            ];
        }

        // 2h - 24h
        $refundAmount = round($tutorEarnings * 0.5, 2);
        $tutorCompensation = round($tutorEarnings * 0.5, 2);
        return [
            'can_cancel' => true,
            'requires_dispute' => false,
            'refund_amount' => $refundAmount,
            'platform_fee_retained' => $platformFee,
            'tutor_compensation' => $tutorCompensation,
            'window_label' => 'H-24 Jam s.d. H-2 Jam (Refund 50% Honor Tentor)',
            'description' => '50% honor tentor (Rp ' . number_format($refundAmount, 0, ',', '.') . ') akan dikembalikan ke saldo dompet Anda, dan 50% (Rp ' . number_format($tutorCompensation, 0, ',', '.') . ') diberikan kepada tentor sebagai kompensasi persiapan.',
        ];
    }
}
