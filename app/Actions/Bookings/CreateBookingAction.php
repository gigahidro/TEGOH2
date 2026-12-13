<?php

namespace App\Actions\Bookings;

use App\Models\Booking;
use App\Models\Transaction;
use App\Models\TutorProfile;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreateBookingAction
{
    public function execute(array $data, User $student): Booking
    {
        $tutor = TutorProfile::with('user')->findOrFail($data['tutor_id']);

        if (!$tutor->user || $tutor->user->status !== 'ACTIVE' || $tutor->verification_status !== 'APPROVED') {
            throw ValidationException::withMessages([
                'tutor_id' => 'Tentor tidak dapat menerima pesanan sesi baru karena akun sedang dinonaktifkan atau belum diverifikasi.',
            ]);
        }

        $startTime = Carbon::createFromFormat('H:i', $data['start_time']);
        $durationHours = (int) $data['duration_hours'];
        $endTime = (clone $startTime)->addHours($durationHours);

        $scheduledDate = Carbon::parse($data['scheduled_date'])->format('Y-m-d');
        $startTimeFormatted = $startTime->format('H:i:s');
        $endTimeFormatted = $endTime->format('H:i:s');

        // Pertahanan mendalam: Jadwal bimbingan minimal 1 jam dari waktu pemesanan saat ini
        if (Carbon::parse("{$scheduledDate} {$startTimeFormatted}")->lte(now()->addMinutes(60))) {
            throw ValidationException::withMessages([
                'start_time' => 'Jadwal bimbingan minimal 1 jam dari waktu pemesanan saat ini agar tentor dapat mempersiapkan perjalanan.',
            ]);
        }

        $gmapsLink = $data['gmaps_link'] ?? null;
        if (empty($gmapsLink) && !empty($data['latitude']) && !empty($data['longitude'])) {
            $gmapsLink = "https://www.google.com/maps?q={$data['latitude']},{$data['longitude']}";
        }

        // Redis Lock: lock:tutor:{tutor_id}:{date}:{start_time} (TTL 10 seconds to protect against concurrent checkout race conditions)
        $lockKey = "booking:tutor:{$tutor->id}:{$scheduledDate}:{$startTimeFormatted}";
        $lock = Cache::lock($lockKey, 10);

        if (!$lock->get()) {
            throw ValidationException::withMessages([
                'start_time' => 'Slot waktu ini sedang dalam proses pemesanan oleh murid lain. Silakan coba sesaat lagi.',
            ]);
        }

        try {
            // Cek double-booking pada database (overlapping bookings yang aktif)
            $hasOverlap = Booking::where('tutor_id', $tutor->id)
                ->whereDate('scheduled_date', $scheduledDate)
                ->whereIn('status', ['PAID', 'CONFIRMED_BY_TUTOR', 'IN_PROGRESS', 'PENDING_PAYMENT'])
                ->where(function ($query) use ($startTimeFormatted, $endTimeFormatted) {
                    $query->where('start_time', '<', $endTimeFormatted)
                          ->where('end_time', '>', $startTimeFormatted);
                })
                ->exists();

            if ($hasOverlap) {
                throw ValidationException::withMessages([
                    'start_time' => 'Tentor sudah memiliki jadwal lain pada jam tersebut. Silakan pilih jam lain.',
                ]);
            }

            // Standar Tarif Terpusat TEGOH:
            // - Honor tentor: Rp 50.000 / jam
            // - Keuntungan / platform fee TEGOH: Rp 10.000 / jam
            // - Total dibayar murid: Rp 60.000 / jam
            $tutorEarnings = 50000.00 * $durationHours;
            $platformFee = 10000.00 * $durationHours;
            $totalAmount = 60000.00 * $durationHours;

            // Generate Booking Code & PIN
            $bookingCode = 'TGH-' . strtoupper(Str::random(8));
            $checkinPin = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);

            $booking = DB::transaction(function () use (
                $data,
                $student,
                $tutor,
                $scheduledDate,
                $startTimeFormatted,
                $endTimeFormatted,
                $durationHours,
                $totalAmount,
                $platformFee,
                $tutorEarnings,
                $bookingCode,
                $checkinPin,
                $gmapsLink
            ) {
                $booking = Booking::create([
                    'booking_code' => $bookingCode,
                    'student_id' => $student->id,
                    'tutor_id' => $tutor->id,
                    'district_id' => $data['district_id'],
                    'subject_name' => $data['subject_name'],
                    'learning_address' => $data['learning_address'],
                    'latitude' => $data['latitude'] ?? null,
                    'longitude' => $data['longitude'] ?? null,
                    'gmaps_link' => $gmapsLink ?? ($data['gmaps_link'] ?? ''),
                    'address_notes' => $data['address_notes'] ?? null,
                    'scheduled_date' => $scheduledDate,
                    'start_time' => $startTimeFormatted,
                    'end_time' => $endTimeFormatted,
                    'total_hours' => $durationHours,
                    'total_amount' => $totalAmount,
                    'platform_fee' => $platformFee,
                    'tutor_earnings' => $tutorEarnings,
                    'status' => 'PENDING_PAYMENT',
                    'checkin_pin' => $checkinPin,
                ]);

                Transaction::create([
                    'booking_id' => $booking->id,
                    'payment_gateway_ref' => 'REF-' . strtoupper(Str::random(12)),
                    'payment_method' => 'QRIS',
                    'amount' => $totalAmount,
                    'payment_status' => 'UNPAID',
                    'escrow_status' => 'HELD',
                ]);

                return $booking;
            });

            app(\App\Services\FcmNotificationService::class)->notifyAdmins(
                eventType: 'BOOKING_CREATED',
                title: 'Booking Sesi Baru',
                message: "{$student->name} memesan {$booking->subject_name} ({$booking->booking_code}).",
                extraData: ['booking_id' => $booking->id],
            );

            return $booking;
        } finally {
            $lock->release();
        }
    }
}
