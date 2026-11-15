<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\CoverageDistrict;
use App\Models\Transaction;
use App\Models\TutorProfile;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RescheduleBookingTest extends TestCase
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

    public function test_student_can_request_reschedule_successfully_when_more_than_two_hours_before_session(): void
    {
        // Sesi lusa jam 14:00 - 16:00 (jauh > 2 jam)
        $scheduledDate = now()->addDays(2)->format('Y-m-d');
        $booking = $this->createBooking('PAID', $scheduledDate, '14:00:00', '16:00:00', 2.0);

        $proposedDate = now()->addDays(3)->format('Y-m-d');
        $proposedStartTime = '10:00';

        $response = $this->actingAs($this->student)
            ->post(route('booking.reschedule.request', $booking->id), [
                'proposed_date' => $proposedDate,
                'proposed_start_time' => $proposedStartTime,
                'reason' => 'Ada acara mendadak di sekolah',
            ]);

        $response->assertSessionHas('success');
        $booking->refresh();

        $this->assertEquals('PENDING_APPROVAL', $booking->reschedule_status);
        $this->assertEquals('STUDENT', $booking->reschedule_requested_by);
        $this->assertEquals('Ada acara mendadak di sekolah', $booking->reschedule_reason);
        $this->assertEquals($proposedDate, $booking->reschedule_proposed_date->format('Y-m-d'));
        $this->assertEquals('10:00:00', $booking->reschedule_proposed_start_time);
        $this->assertEquals('12:00:00', $booking->reschedule_proposed_end_time);
        $this->assertNotNull($booking->reschedule_requested_at);
        $this->assertNull($booking->reschedule_responded_at);
    }

    public function test_request_reschedule_rejected_when_less_than_two_hours_before_session(): void
    {
        // Set waktu simulasi
        $now = Carbon::parse('2026-11-20 14:00:00');
        Carbon::setTestNow($now);

        // Sesi dimulai 1 jam dari sekarang (15:00:00)
        $scheduledDate = '2026-11-20';
        $booking = $this->createBooking('PAID', $scheduledDate, '15:00:00', '17:00:00', 2.0);

        $proposedDate = '2026-11-21';
        $proposedStartTime = '10:00';

        $response = $this->actingAs($this->student)
            ->post(route('booking.reschedule.request', $booking->id), [
                'proposed_date' => $proposedDate,
                'proposed_start_time' => $proposedStartTime,
                'reason' => 'Ingin pindah jadwal',
            ]);

        $response->assertSessionHasErrors('reschedule');
        $booking->refresh();

        $this->assertNull($booking->reschedule_status);

        Carbon::setTestNow();
    }

    public function test_request_reschedule_rejected_when_proposed_time_is_less_than_two_hours_from_now(): void
    {
        $now = Carbon::parse('2026-11-20 10:00:00');
        Carbon::setTestNow($now);

        // Sesi awal lusa
        $booking = $this->createBooking('PAID', '2026-11-22', '14:00:00', '16:00:00', 2.0);

        // Jadwal baru diajukan hanya 1 jam dari sekarang (11:00 hari ini)
        $response = $this->actingAs($this->student)
            ->post(route('booking.reschedule.request', $booking->id), [
                'proposed_date' => '2026-11-20',
                'proposed_start_time' => '11:00',
                'reason' => 'Mau belajar sekarang saja',
            ]);

        $response->assertSessionHasErrors('proposed_start_time');
        $booking->refresh();

        $this->assertNull($booking->reschedule_status);

        Carbon::setTestNow();
    }

    public function test_counterpart_can_approve_reschedule_and_updates_booking_schedule(): void
    {
        $scheduledDate = now()->addDays(2)->format('Y-m-d');
        $booking = $this->createBooking('PAID', $scheduledDate, '14:00:00', '16:00:00', 2.0);

        $proposedDate = now()->addDays(4)->format('Y-m-d');

        // Murid mengajukan reschedule
        $this->actingAs($this->student)
            ->post(route('booking.reschedule.request', $booking->id), [
                'proposed_date' => $proposedDate,
                'proposed_start_time' => '09:00',
                'reason' => 'Pergeseran jadwal',
            ]);

        $booking->refresh();
        $this->assertEquals('PENDING_APPROVAL', $booking->reschedule_status);

        // Tentor (pihak lawan) menyetujui
        $response = $this->actingAs($this->tutorUser)
            ->post(route('booking.reschedule.approve', $booking->id));

        $response->assertSessionHas('success');
        $booking->refresh();

        $this->assertEquals('APPROVED', $booking->reschedule_status);
        $this->assertEquals($proposedDate, $booking->scheduled_date->format('Y-m-d'));
        $this->assertEquals('09:00:00', $booking->start_time);
        $this->assertEquals('11:00:00', $booking->end_time);
        $this->assertNotNull($booking->reschedule_responded_at);

        // Dana escrow tetap HELD
        $booking->load('transaction');
        $this->assertEquals('HELD', $booking->transaction->escrow_status);
    }

    public function test_counterpart_can_reject_reschedule_leaving_original_schedule_intact(): void
    {
        $scheduledDate = now()->addDays(2)->format('Y-m-d');
        $booking = $this->createBooking('PAID', $scheduledDate, '14:00:00', '16:00:00', 2.0);

        $proposedDate = now()->addDays(4)->format('Y-m-d');

        // Murid mengajukan reschedule
        $this->actingAs($this->student)
            ->post(route('booking.reschedule.request', $booking->id), [
                'proposed_date' => $proposedDate,
                'proposed_start_time' => '09:00',
                'reason' => 'Pergeseran jadwal',
            ]);

        $booking->refresh();
        $this->assertEquals('PENDING_APPROVAL', $booking->reschedule_status);

        // Tentor menolak pengajuan
        $response = $this->actingAs($this->tutorUser)
            ->post(route('booking.reschedule.reject', $booking->id));

        $response->assertSessionHas('success');
        $booking->refresh();

        $this->assertEquals('REJECTED', $booking->reschedule_status);
        // Jadwal utama tetap jadwal awal
        $this->assertEquals($scheduledDate, $booking->scheduled_date->format('Y-m-d'));
        $this->assertEquals('14:00:00', $booking->start_time);
        $this->assertEquals('16:00:00', $booking->end_time);
        $this->assertNotNull($booking->reschedule_responded_at);
    }

    public function test_prevent_double_booking_overlap_during_reschedule_request(): void
    {
        $targetDate = now()->addDays(3)->format('Y-m-d');

        // Booking 1 milik siswa lain pada targetDate jam 10:00 - 12:00
        $otherStudent = User::factory()->create(['role' => 'STUDENT']);
        Booking::create([
            'booking_code' => 'TGH-OTHER1',
            'student_id' => $otherStudent->id,
            'tutor_id' => $this->tutorProfile->id,
            'district_id' => $this->district->id,
            'subject_name' => 'Fisika SMA',
            'learning_address' => 'Jl. Merbabu',
            'gmaps_link' => 'https://maps.google.com',
            'scheduled_date' => $targetDate,
            'start_time' => '10:00:00',
            'end_time' => '12:00:00',
            'total_hours' => 2.0,
            'total_amount' => 120000.00,
            'platform_fee' => 20000.00,
            'tutor_earnings' => 100000.00,
            'status' => 'PAID',
            'checkin_pin' => '654321',
        ]);

        // Booking 2 (yang ingin di-reschedule)
        $booking = $this->createBooking('PAID', now()->addDays(2)->format('Y-m-d'), '14:00:00', '16:00:00', 2.0);

        // Coba ajukan reschedule ke targetDate jam 11:00 - 13:00 (bentrok dengan 10:00 - 12:00)
        $response = $this->actingAs($this->student)
            ->post(route('booking.reschedule.request', $booking->id), [
                'proposed_date' => $targetDate,
                'proposed_start_time' => '11:00',
                'reason' => 'Mau geser jam',
            ]);

        $response->assertSessionHasErrors('proposed_start_time');
        $booking->refresh();
        $this->assertNull($booking->reschedule_status);
    }

    public function test_prevent_double_booking_overlap_during_approval(): void
    {
        $targetDate = now()->addDays(3)->format('Y-m-d');
        $booking = $this->createBooking('PAID', now()->addDays(2)->format('Y-m-d'), '14:00:00', '16:00:00', 2.0);

        // Murid mengajukan jadwal baru jam 08:00 - 10:00 (saat itu kosong)
        $this->actingAs($this->student)
            ->post(route('booking.reschedule.request', $booking->id), [
                'proposed_date' => $targetDate,
                'proposed_start_time' => '08:00',
                'reason' => 'Pagi hari',
            ]);

        $booking->refresh();
        $this->assertEquals('PENDING_APPROVAL', $booking->reschedule_status);

        // Tiba-tiba ada booking lain yang masuk dan terbayar pada slot tersebut sebelum diapprove
        $otherStudent = User::factory()->create(['role' => 'STUDENT']);
        Booking::create([
            'booking_code' => 'TGH-OTHER2',
            'student_id' => $otherStudent->id,
            'tutor_id' => $this->tutorProfile->id,
            'district_id' => $this->district->id,
            'subject_name' => 'Fisika SMA',
            'learning_address' => 'Jl. Merbabu',
            'gmaps_link' => 'https://maps.google.com',
            'scheduled_date' => $targetDate,
            'start_time' => '08:30:00',
            'end_time' => '10:30:00',
            'total_hours' => 2.0,
            'total_amount' => 120000.00,
            'platform_fee' => 20000.00,
            'tutor_earnings' => 100000.00,
            'status' => 'PAID',
            'checkin_pin' => '654322',
        ]);

        // Tentor mencoba menyetujui, harus gagal karena slot sudah terisi bentrok
        $response = $this->actingAs($this->tutorUser)
            ->post(route('booking.reschedule.approve', $booking->id));

        $response->assertSessionHasErrors('reschedule');
        $booking->refresh();
        $this->assertEquals('PENDING_APPROVAL', $booking->reschedule_status);
    }

    public function test_requester_cannot_approve_their_own_reschedule_request(): void
    {
        $booking = $this->createBooking('PAID', now()->addDays(2)->format('Y-m-d'), '14:00:00', '16:00:00', 2.0);

        $this->actingAs($this->student)
            ->post(route('booking.reschedule.request', $booking->id), [
                'proposed_date' => now()->addDays(3)->format('Y-m-d'),
                'proposed_start_time' => '10:00',
                'reason' => 'Coba',
            ]);

        // Murid mencoba menyetujui permintaannya sendiri
        $response = $this->actingAs($this->student)
            ->post(route('booking.reschedule.approve', $booking->id));

        $response->assertSessionHasErrors('reschedule');
        $booking->refresh();
        $this->assertEquals('PENDING_APPROVAL', $booking->reschedule_status);
    }

    public function test_tutor_can_request_reschedule_and_student_can_approve(): void
    {
        $scheduledDate = now()->addDays(2)->format('Y-m-d');
        $booking = $this->createBooking('CONFIRMED_BY_TUTOR', $scheduledDate, '14:00:00', '16:00:00', 2.0);

        $proposedDate = now()->addDays(5)->format('Y-m-d');

        // Tentor mengajukan reschedule
        $response = $this->actingAs($this->tutorUser)
            ->post(route('booking.reschedule.request', $booking->id), [
                'proposed_date' => $proposedDate,
                'proposed_start_time' => '13:00',
                'reason' => 'Ada ujian praktikum kampus',
            ]);

        $response->assertSessionHas('success');
        $booking->refresh();

        $this->assertEquals('PENDING_APPROVAL', $booking->reschedule_status);
        $this->assertEquals('TUTOR', $booking->reschedule_requested_by);
        $this->assertEquals('Ada ujian praktikum kampus', $booking->reschedule_reason);

        // Murid menyetujui permohonan tentor
        $approveResponse = $this->actingAs($this->student)
            ->post(route('booking.reschedule.approve', $booking->id));

        $approveResponse->assertSessionHas('success');
        $booking->refresh();

        $this->assertEquals('APPROVED', $booking->reschedule_status);
        $this->assertEquals($proposedDate, $booking->scheduled_date->format('Y-m-d'));
        $this->assertEquals('13:00:00', $booking->start_time);
        $this->assertEquals('15:00:00', $booking->end_time);
    }

    public function test_cannot_request_reschedule_for_unsupported_booking_status(): void
    {
        $booking = $this->createBooking('PENDING_PAYMENT', now()->addDays(2)->format('Y-m-d'), '14:00:00', '16:00:00', 2.0);

        $response = $this->actingAs($this->student)
            ->post(route('booking.reschedule.request', $booking->id), [
                'proposed_date' => now()->addDays(3)->format('Y-m-d'),
                'proposed_start_time' => '10:00',
                'reason' => 'Test',
            ]);

        $response->assertSessionHasErrors('booking');
    }

    public function test_cannot_request_reschedule_if_already_pending_approval(): void
    {
        $booking = $this->createBooking('PAID', now()->addDays(2)->format('Y-m-d'), '14:00:00', '16:00:00', 2.0);

        // Request pertama
        $this->actingAs($this->student)
            ->post(route('booking.reschedule.request', $booking->id), [
                'proposed_date' => now()->addDays(3)->format('Y-m-d'),
                'proposed_start_time' => '10:00',
                'reason' => 'Request pertama',
            ]);

        // Request kedua saat masih PENDING_APPROVAL
        $response = $this->actingAs($this->student)
            ->post(route('booking.reschedule.request', $booking->id), [
                'proposed_date' => now()->addDays(4)->format('Y-m-d'),
                'proposed_start_time' => '10:00',
                'reason' => 'Request kedua',
            ]);

        $response->assertSessionHasErrors('reschedule');
    }

    public function test_unauthorized_user_cannot_request_or_respond_reschedule(): void
    {
        $booking = $this->createBooking('PAID', now()->addDays(2)->format('Y-m-d'), '14:00:00', '16:00:00', 2.0);
        $stranger = User::factory()->create(['role' => 'STUDENT']);

        // Orang luar tidak boleh request reschedule
        $response = $this->actingAs($stranger)
            ->post(route('booking.reschedule.request', $booking->id), [
                'proposed_date' => now()->addDays(3)->format('Y-m-d'),
                'proposed_start_time' => '10:00',
            ]);

        $response->assertStatus(403);

        // Murid request reschedule
        $this->actingAs($this->student)
            ->post(route('booking.reschedule.request', $booking->id), [
                'proposed_date' => now()->addDays(3)->format('Y-m-d'),
                'proposed_start_time' => '10:00',
            ]);

        // Orang luar tidak boleh approve
        $approveResponse = $this->actingAs($stranger)
            ->post(route('booking.reschedule.approve', $booking->id));

        $approveResponse->assertStatus(403);
    }
}
