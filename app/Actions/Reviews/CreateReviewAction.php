<?php

namespace App\Actions\Reviews;

use App\Models\Booking;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateReviewAction
{
    public function execute(Booking $booking, User $student, array $data): Review
    {
        if ($booking->student_id !== $student->id) {
            throw ValidationException::withMessages([
                'booking' => 'Hanya murid yang dapat memberikan ulasan pada sesi ini.',
            ]);
        }

        if ($booking->status !== 'COMPLETED') {
            throw ValidationException::withMessages([
                'booking' => 'Ulasan hanya dapat diberikan setelah sesi belajar selesai (COMPLETED).',
            ]);
        }

        if (Review::where('booking_id', $booking->id)->exists()) {
            throw ValidationException::withMessages([
                'booking' => 'Anda sudah memberikan ulasan untuk sesi ini.',
            ]);
        }

        try {
            return DB::transaction(function () use ($booking, $student, $data) {
                $review = Review::create([
                    'booking_id' => $booking->id,
                    'student_id' => $student->id,
                    'tutor_id' => $booking->tutor_id,
                    'rating' => (int) $data['rating'],
                    'comment' => $data['comment'] ?? null,
                ]);

                // Hitung ulang rating_avg dan total_reviews tentor secara atomik
                $tutor = $booking->tutor;
                if ($tutor) {
                    $stats = Review::where('tutor_id', $tutor->id)
                        ->selectRaw('COUNT(*) as total_reviews, AVG(rating) as avg_rating')
                        ->first();

                    $tutor->update([
                        'total_reviews' => (int) $stats->total_reviews,
                        'rating_avg' => round((float) $stats->avg_rating, 2),
                    ]);
                }

                return $review;
            });
        } catch (UniqueConstraintViolationException) {
            // Dua kiriman bersamaan: ulasan pertama sudah tersimpan lebih dulu.
            throw ValidationException::withMessages([
                'booking' => 'Anda sudah memberikan ulasan untuk sesi ini.',
            ]);
        }
    }
}
