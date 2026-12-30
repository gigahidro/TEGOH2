<?php

namespace Tests\Feature;

use App\Actions\Reviews\CreateReviewAction;
use App\Models\Booking;
use App\Models\CoverageDistrict;
use App\Models\Review;
use App\Models\TutorProfile;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DatabaseUniqueConstraintTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_rejects_second_review_for_same_booking(): void
    {
        $booking = $this->completedBooking();
        DB::table('reviews')->insert($this->reviewRow($booking));

        $this->expectException(UniqueConstraintViolationException::class);
        DB::table('reviews')->insert($this->reviewRow($booking));
    }

    public function test_database_rejects_second_tutor_profile_for_same_user(): void
    {
        $user = User::factory()->create(['role' => 'TUTOR']);
        $this->tutorProfile($user);

        $this->expectException(UniqueConstraintViolationException::class);
        $this->tutorProfile($user);
    }

    public function test_second_review_gets_validation_message(): void
    {
        $booking = $this->completedBooking();
        $action = app(CreateReviewAction::class);
        $action->execute($booking, $booking->student, ['rating' => 5]);

        try {
            $action->execute($booking, $booking->student, ['rating' => 1]);
            $this->fail('Ulasan kedua seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('booking', $e->errors());
        }

        $this->assertSame(1, Review::count());
        $this->assertEquals(5, $booking->tutor->fresh()->rating_avg);
    }

    public function test_simultaneous_review_gets_validation_message_instead_of_server_error(): void
    {
        $booking = $this->completedBooking();

        // Ulasan lain masuk setelah pengecekan exists() tetapi sebelum penyimpanan.
        Review::creating(function () use ($booking) {
            DB::table('reviews')->insert($this->reviewRow($booking));
        });

        try {
            app(CreateReviewAction::class)->execute($booking, $booking->student, ['rating' => 5]);
            $this->fail('Ulasan bersamaan seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertSame(
                'Anda sudah memberikan ulasan untuk sesi ini.',
                $e->errors()['booking'][0]
            );
        }
    }

    private function reviewRow(Booking $booking): array
    {
        return [
            'id' => (string) Str::uuid(),
            'booking_id' => $booking->id,
            'student_id' => $booking->student_id,
            'tutor_id' => $booking->tutor_id,
            'rating' => 4,
        ];
    }

    private function tutorProfile(User $user): TutorProfile
    {
        return TutorProfile::create([
            'user_id' => $user->id,
            'university' => 'UNS',
            'major' => 'PTIK',
            'semester' => 5,
            'hourly_rate' => 75000,
            'verification_status' => 'APPROVED',
        ]);
    }

    private function completedBooking(): Booking
    {
        $district = CoverageDistrict::create([
            'province' => 'Jawa Tengah',
            'city' => 'Surakarta',
            'district_name' => 'Jebres',
            'is_active' => true,
        ]);
        $student = User::factory()->create(['role' => 'STUDENT']);
        $tutor = $this->tutorProfile(User::factory()->create(['role' => 'TUTOR']));

        return Booking::create([
            'booking_code' => 'TGO-UNIK1',
            'student_id' => $student->id,
            'tutor_id' => $tutor->id,
            'district_id' => $district->id,
            'subject_name' => 'Informatika',
            'learning_address' => 'Jl. Ir. Sutami',
            'gmaps_link' => 'https://maps.google.com',
            'scheduled_date' => now()->toDateString(),
            'start_time' => '15:00',
            'end_time' => '17:00',
            'total_hours' => 2,
            'total_amount' => 150000,
            'platform_fee' => 15000,
            'tutor_earnings' => 135000,
            'status' => 'COMPLETED',
        ]);
    }
}
