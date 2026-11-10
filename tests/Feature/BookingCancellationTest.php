<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\CoverageDistrict;
use App\Models\Transaction;
use App\Models\TutorProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingCancellationTest extends TestCase
{
    use RefreshDatabase;

    private User $student;
    private User $tutorUser;
    private TutorProfile $tutorProfile;
    private CoverageDistrict $district;

    protected function setUp(): void
    {
        parent::setUp();

        $this->district = CoverageDistrict::create([
            'province' => 'Jawa Tengah',
            'city' => 'Surakarta',
            'district_name' => 'Banjarsari',
            'is_active' => true,
        ]);

        $this->student = User::factory()->create([
            'role' => 'STUDENT',
            'wallet_balance' => 0.00,
        ]);

        $this->tutorUser = User::factory()->create([
            'role' => 'TUTOR',
        ]);

        $this->tutorProfile = TutorProfile::create([
            'user_id' => $this->tutorUser->id,
            'university' => 'Universitas Sebelas Maret',
            'major' => 'Pendidikan Matematika',
            'semester' => 6,
            'student_card_url' => 'cards/tutor.jpg',
            'hourly_rate' => 50000.00,
            'wallet_balance' => 0.00,
            'verification_status' => 'APPROVED',
        ]);
    }

    private function createBooking(string $status, string $date, string $startTime, string $endTime, float $hours = 2.0): Booking
    {
        $tutorEarnings = 50000.00 * $hours;
        $platformFee = 10000.00 * $hours;
        $totalAmount = 60000.00 * $hours;

        $booking = Booking::create([
            'booking_code' => 'TGH-' . strtoupper(fake()->lexify('????????')),
            'student_id' => $this->student->id,
            'tutor_id' => $this->tutorProfile->id,
            'district_id' => $this->district->id,
            'subject_name' => 'Matematika SMA',
            'learning_address' => 'Jl. Slamet Riyadi No. 12',
            'gmaps_link' => 'https://maps.google.com',
            'scheduled_date' => $date,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'total_hours' => $hours,
            'total_amount' => $totalAmount,
            'platform_fee' => $platformFee,
            'tutor_earnings' => $tutorEarnings,
            'status' => $status,
            'checkin_pin' => '123456',
        ]);

        Transaction::create([
            'booking_id' => $booking->id,
            'payment_gateway_ref' => 'REF-' . strtoupper(fake()->lexify('????????????')),
            'payment_method' => 'QRIS',
            'amount' => $totalAmount,
            'payment_status' => $status === 'PAID' ? 'SETTLED' : 'UNPAID',
            'escrow_status' => 'HELD',
            'paid_at' => $status === 'PAID' ? now() : null,
        ]);

        return $booking;
    }

    public function test_student_can_cancel_pending_payment_booking_freely(): void
    {
        $scheduledDate = now()->addDays(2)->format('Y-m-d');
        $booking = $this->createBooking('PENDING_PAYMENT', $scheduledDate, '14:00:00', '16:00:00');

        $response = $this->actingAs($this->student)
            ->post(route('booking.cancel', $booking->id), [
                'reason' => 'Perubahan rencana belajar',
            ]);

        $response->assertRedirect(route('student.booking.show', $booking->id));
        $booking->refresh();

        $this->assertEquals('CANCELLED', $booking->status);
        $this->assertEquals('STUDENT', $booking->cancelled_by);
        $this->assertEquals(0.00, (float) $this->student->fresh()->wallet_balance);
        $this->assertEquals(0.00, (float) $this->tutorProfile->fresh()->wallet_balance);
    }

    public function test_student_cancelling_more_than_24h_receives_100_percent_tutor_earnings_refund(): void
    {
        // 48 jam ke depan (> 24 jam)
        $scheduledDate = now()->addHours(48)->format('Y-m-d');
        $startTime = now()->addHours(48)->format('H:i:s');
        $endTime = now()->addHours(50)->format('H:i:s');

        // 2 jam bimbingan: total 120.000, tutor earnings 100.000, platform fee 20.000
        $booking = $this->createBooking('PAID', $scheduledDate, $startTime, $endTime, 2.0);

        $response = $this->actingAs($this->student)
            ->post(route('booking.cancel', $booking->id), [
                'reason' => 'Ada acara keluarga mendadak',
            ]);

        $response->assertRedirect(route('student.booking.show', $booking->id));
        $booking->refresh();

        $this->assertEquals('CANCELLED', $booking->status);
        $this->assertEquals('STUDENT', $booking->cancelled_by);
        // Refund 100% honor tentor (Rp 100.000)
        $this->assertEquals(100000.00, (float) $this->student->fresh()->wallet_balance);
        $this->assertEquals(100000.00, (float) $booking->refund_amount);
        $this->assertEquals(0.00, (float) $this->tutorProfile->fresh()->wallet_balance);
        $this->assertEquals('REFUNDED', $booking->transaction->fresh()->escrow_status);
    }

    public function test_student_cancelling_between_2h_and_24h_splits_compensation_to_tutor(): void
    {
        // 5 jam ke depan (antara 2h dan 24h)
        $scheduledDate = now()->addHours(5)->format('Y-m-d');
        $startTime = now()->addHours(5)->format('H:i:s');
        $endTime = now()->addHours(7)->format('H:i:s');

        // 2 jam bimbingan: tutor earnings 100.000
        $booking = $this->createBooking('PAID', $scheduledDate, $startTime, $endTime, 2.0);

        $response = $this->actingAs($this->student)
            ->post(route('booking.cancel', $booking->id), [
                'reason' => 'Badan kurang sehat',
            ]);

        $response->assertRedirect(route('student.booking.show', $booking->id));
        $booking->refresh();

        $this->assertEquals('CANCELLED', $booking->status);
        $this->assertEquals('STUDENT', $booking->cancelled_by);
        // 50% honor tentor (Rp 50.000) ke student wallet
        $this->assertEquals(50000.00, (float) $this->student->fresh()->wallet_balance);
        // 50% honor tentor (Rp 50.000) ke tutor wallet sebagai kompensasi
        $this->assertEquals(50000.00, (float) $this->tutorProfile->fresh()->wallet_balance);
        $this->assertEquals('REFUNDED', $booking->transaction->fresh()->escrow_status);
    }

    public function test_student_cannot_cancel_less_than_2h_before_session(): void
    {
        // 1 jam ke depan (< 2h)
        $scheduledDate = now()->addHour(1)->format('Y-m-d');
        $startTime = now()->addHour(1)->format('H:i:s');
        $endTime = now()->addHour(3)->format('H:i:s');

        $booking = $this->createBooking('PAID', $scheduledDate, $startTime, $endTime, 2.0);

        $response = $this->actingAs($this->student)
            ->post(route('booking.cancel', $booking->id), [
                'reason' => 'Mendadak ada urusan',
            ]);

        $response->assertSessionHasErrors('cancellation');
        $booking->refresh();

        $this->assertEquals('PAID', $booking->status);
        $this->assertEquals(0.00, (float) $this->student->fresh()->wallet_balance);
        $this->assertEquals(0.00, (float) $this->tutorProfile->fresh()->wallet_balance);
    }

    public function test_tutor_emergency_cancellation_refunds_100_percent_to_student(): void
    {
        $scheduledDate = now()->addHours(4)->format('Y-m-d');
        $startTime = now()->addHours(4)->format('H:i:s');
        $endTime = now()->addHours(6)->format('H:i:s');

        // Total amount 120.000 (termasuk platform fee)
        $booking = $this->createBooking('PAID', $scheduledDate, $startTime, $endTime, 2.0);

        $response = $this->actingAs($this->tutorUser)
            ->post(route('booking.tutor_cancel', $booking->id), [
                'reason' => 'Sakit mendadak / Demam tinggi',
            ]);

        $booking->refresh();

        $this->assertEquals('CANCELLED', $booking->status);
        $this->assertEquals('TUTOR', $booking->cancelled_by);
        // Murid menerima refund penuh 100% total_amount (Rp 120.000)
        $this->assertEquals(120000.00, (float) $this->student->fresh()->wallet_balance);
        $this->assertEquals(120000.00, (float) $booking->refund_amount);
        $this->assertEquals('REFUNDED', $booking->transaction->fresh()->escrow_status);
    }

    public function test_student_can_pay_using_wallet_balance(): void
    {
        // Murid memiliki saldo dompet Rp 150.000
        $this->student->update(['wallet_balance' => 150000.00]);

        $scheduledDate = now()->addDays(3)->format('Y-m-d');
        // Total amount 120.000
        $booking = $this->createBooking('PENDING_PAYMENT', $scheduledDate, '14:00:00', '16:00:00', 2.0);

        $response = $this->actingAs($this->student)
            ->post(route('student.booking.pay_wallet', $booking->id));

        $response->assertRedirect(route('student.booking.show', $booking->id));
        $booking->refresh();

        $this->assertEquals('PAID', $booking->status);
        $this->assertEquals('WALLET', $booking->transaction->payment_method);
        $this->assertEquals('SETTLED', $booking->transaction->payment_status);
        $this->assertEquals('HELD', $booking->transaction->escrow_status);
        // Saldo tersisa: 150.000 - 120.000 = 30.000
        $this->assertEquals(30000.00, (float) $this->student->fresh()->wallet_balance);
    }

    public function test_tutor_cannot_see_checkin_pin_on_booking_show(): void
    {
        $scheduledDate = now()->addDays(3)->format('Y-m-d');
        $booking = $this->createBooking('PAID', $scheduledDate, '14:00:00', '16:00:00', 2.0);

        // Akses sebagai Tutor
        $response = $this->actingAs($this->tutorUser)
            ->get(route('student.booking.show', $booking->id));

        $response->assertOk();
        $response->assertInertia(fn ($page) => 
            $page->component('Student/Booking/Show')
                 ->where('booking.checkin_pin', null)
                 ->where('isTutor', true)
        );

        // Akses sebagai Murid (harus melihat PIN)
        $responseStudent = $this->actingAs($this->student)
            ->get(route('student.booking.show', $booking->id));

        $responseStudent->assertOk();
        $responseStudent->assertInertia(fn ($page) => 
            $page->component('Student/Booking/Show')
                 ->where('booking.checkin_pin', '123456')
                 ->where('isTutor', false)
        );
    }

    public function test_tutor_and_student_can_view_cancelled_booking_show_page(): void
    {
        $scheduledDate = now()->addDays(2)->format('Y-m-d');
        $booking = $this->createBooking('CANCELLED', $scheduledDate, '14:00:00', '16:00:00', 2.0);
        $booking->update([
            'cancelled_by' => 'STUDENT',
            'cancellation_reason' => 'Perubahan agenda',
            'refund_amount' => 100000.00,
        ]);

        // Tutor views cancelled booking
        $responseTutor = $this->actingAs($this->tutorUser)
            ->get(route('student.booking.show', $booking->id));

        $responseTutor->assertOk();
        $responseTutor->assertInertia(fn ($page) => 
            $page->component('Student/Booking/Show')
                 ->where('booking.status', 'CANCELLED')
                 ->where('isTutor', true)
        );

        // Student views cancelled booking
        $responseStudent = $this->actingAs($this->student)
            ->get(route('student.booking.show', $booking->id));

        $responseStudent->assertOk();
        $responseStudent->assertInertia(fn ($page) => 
            $page->component('Student/Booking/Show')
                 ->where('booking.status', 'CANCELLED')
                 ->where('isTutor', false)
        );
    }
}
