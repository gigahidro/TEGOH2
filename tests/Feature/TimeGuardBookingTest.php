<?php

namespace Tests\Feature;

use App\Actions\Bookings\CheckinBookingAction;
use App\Actions\Bookings\CreateBookingAction;
use App\Models\Booking;
use App\Models\CoverageDistrict;
use App\Models\TutorProfile;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TimeGuardBookingTest extends TestCase
{
    use RefreshDatabase;

    private CoverageDistrict $district;
    private User $student;
    private User $tutorUser;
    private TutorProfile $tutorProfile;

    protected function setUp(): void
    {
        parent::setUp();

        $this->district = CoverageDistrict::create([
            'id' => 1,
            'province' => 'Jawa Tengah',
            'city' => 'Surakarta',
            'district_name' => 'Banjarsari',
            'is_active' => true,
        ]);

        $this->student = User::factory()->create([
            'role' => 'STUDENT',
            'district_id' => $this->district->id,
        ]);

        $this->tutorUser = User::factory()->create(['role' => 'TUTOR']);
        $this->tutorProfile = TutorProfile::create([
            'id' => (string) Str::uuid(),
            'user_id' => $this->tutorUser->id,
            'university' => 'Universitas Sebelas Maret',
            'major' => 'Pendidikan Matematika',
            'semester' => 6,
            'subjects' => ['Matematika SMA'],
            'hourly_rate' => 60000,
            'student_card_url' => 'ktm.jpg',
            'verification_status' => 'APPROVED',
        ]);
    }

    public function test_cannot_book_session_within_60_minutes_from_now(): void
    {
        // Tetapkan waktu simulasi pukul 10:00 WIB
        Carbon::setTestNow(Carbon::parse('2026-11-15 10:00:00'));

        // Coba pesan untuk hari ini pukul 10:30 (hanya 30 menit dari sekarang)
        $response = $this->actingAs($this->student)->post(route('student.booking.store'), [
            'tutor_id' => $this->tutorProfile->id,
            'district_id' => $this->district->id,
            'subject_name' => 'Matematika SMA',
            'learning_address' => 'Jl. Banjarsari No. 10',
            'latitude' => -7.5450,
            'longitude' => 110.8210,
            'gmaps_link' => 'https://maps.google.com/?q=-7.5450,110.8210',
            'scheduled_date' => '2026-11-15',
            'start_time' => '10:30',
            'duration_hours' => 2,
        ]);

        $response->assertSessionHasErrors([
            'start_time' => 'Jadwal bimbingan minimal 1 jam dari waktu pemesanan saat ini agar tentor dapat mempersiapkan perjalanan.',
        ]);

        Carbon::setTestNow();
    }

    public function test_can_book_session_more_than_60_minutes_from_now(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-15 10:00:00'));

        // Pesan untuk hari ini pukul 14:00 (4 jam dari sekarang)
        $response = $this->actingAs($this->student)->post(route('student.booking.store'), [
            'tutor_id' => $this->tutorProfile->id,
            'district_id' => $this->district->id,
            'subject_name' => 'Matematika SMA',
            'learning_address' => 'Jl. Banjarsari No. 10',
            'latitude' => -7.5450,
            'longitude' => 110.8210,
            'gmaps_link' => 'https://maps.google.com/?q=-7.5450,110.8210',
            'scheduled_date' => '2026-11-15',
            'start_time' => '14:00',
            'duration_hours' => 2,
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('bookings', [
            'student_id' => $this->student->id,
            'tutor_id' => $this->tutorProfile->id,
            'scheduled_date' => '2026-11-15 00:00:00',
            'start_time' => '14:00:00',
        ]);

        Carbon::setTestNow();
    }

    public function test_create_booking_action_defense_in_depth_rejects_past_or_soon_times(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-15 10:00:00'));

        $action = new CreateBookingAction();

        $this->expectException(ValidationException::class);

        $action->execute([
            'tutor_id' => $this->tutorProfile->id,
            'district_id' => $this->district->id,
            'subject_name' => 'Matematika SMA',
            'learning_address' => 'Jl. Banjarsari No. 10',
            'latitude' => -7.5450,
            'longitude' => 110.8210,
            'gmaps_link' => 'https://maps.google.com/?q=-7.5450,110.8210',
            'scheduled_date' => '2026-11-15',
            'start_time' => '10:45',
            'duration_hours' => 2,
        ], $this->student);

        Carbon::setTestNow();
    }

    public function test_checkin_fails_if_attempted_too_early(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-15 08:00:00'));

        // Sesi pukul 10:00 s.d 12:00 (H-120 menit)
        $booking = Booking::create([
            'booking_code' => 'TGH-TEST01',
            'student_id' => $this->student->id,
            'tutor_id' => $this->tutorProfile->id,
            'district_id' => $this->district->id,
            'subject_name' => 'Matematika SMA',
            'learning_address' => 'Jl. Banjarsari No. 10',
            'gmaps_link' => 'https://maps.google.com',
            'scheduled_date' => '2026-11-15',
            'start_time' => '10:00:00',
            'end_time' => '12:00:00',
            'total_hours' => 2,
            'total_amount' => 120000,
            'platform_fee' => 20000,
            'tutor_earnings' => 100000,
            'status' => 'CONFIRMED_BY_TUTOR',
            'checkin_pin' => '123456',
        ]);

        $action = new CheckinBookingAction();

        try {
            $action->execute($booking, $this->tutorUser);
            $this->fail('Harusnya melempar ValidationException untuk checkin terlalu awal.');
        } catch (ValidationException $e) {
            $this->assertEquals(
                'Check-in kedatangan hanya dapat dilakukan maksimal 45 menit sebelum sesi bimbingan dimulai.',
                $e->validator->errors()->first('booking')
            );
        }

        Carbon::setTestNow();
    }

    public function test_checkin_succeeds_within_45_minutes_before_start(): void
    {
        // Waktu saat ini: 09:20 (40 menit sebelum 10:00, dalam window H-45)
        Carbon::setTestNow(Carbon::parse('2026-11-15 09:20:00'));

        $booking = Booking::create([
            'booking_code' => 'TGH-TEST02',
            'student_id' => $this->student->id,
            'tutor_id' => $this->tutorProfile->id,
            'district_id' => $this->district->id,
            'subject_name' => 'Matematika SMA',
            'learning_address' => 'Jl. Banjarsari No. 10',
            'gmaps_link' => 'https://maps.google.com',
            'scheduled_date' => '2026-11-15',
            'start_time' => '10:00:00',
            'end_time' => '12:00:00',
            'total_hours' => 2,
            'total_amount' => 120000,
            'platform_fee' => 20000,
            'tutor_earnings' => 100000,
            'status' => 'CONFIRMED_BY_TUTOR',
            'checkin_pin' => '123456',
        ]);

        $action = new CheckinBookingAction();
        $updatedBooking = $action->execute($booking, $this->tutorUser);

        $this->assertEquals('IN_PROGRESS', $updatedBooking->status);
        $this->assertNotNull($updatedBooking->checked_in_at);

        Carbon::setTestNow();
    }

    public function test_checkin_fails_if_session_ended_more_than_60_minutes_ago(): void
    {
        // Sesi 10:00 - 12:00. Toleransi 60 menit berakhir pukul 13:00.
        // Waktu saat ini: 13:15
        Carbon::setTestNow(Carbon::parse('2026-11-15 13:15:00'));

        $booking = Booking::create([
            'booking_code' => 'TGH-TEST03',
            'student_id' => $this->student->id,
            'tutor_id' => $this->tutorProfile->id,
            'district_id' => $this->district->id,
            'subject_name' => 'Matematika SMA',
            'learning_address' => 'Jl. Banjarsari No. 10',
            'gmaps_link' => 'https://maps.google.com',
            'scheduled_date' => '2026-11-15',
            'start_time' => '10:00:00',
            'end_time' => '12:00:00',
            'total_hours' => 2,
            'total_amount' => 120000,
            'platform_fee' => 20000,
            'tutor_earnings' => 100000,
            'status' => 'CONFIRMED_BY_TUTOR',
            'checkin_pin' => '123456',
        ]);

        $action = new CheckinBookingAction();

        try {
            $action->execute($booking, $this->tutorUser);
            $this->fail('Harusnya melempar ValidationException untuk sesi yang telah berakhir.');
        } catch (ValidationException $e) {
            $this->assertEquals(
                'Waktu pelaksanaan sesi bimbingan ini telah berakhir.',
                $e->validator->errors()->first('booking')
            );
        }

        Carbon::setTestNow();
    }

    public function test_dashboard_upcoming_bookings_filters_out_passed_unstarted_sessions(): void
    {
        // Waktu sekarang 14:00 WIB
        Carbon::setTestNow(Carbon::parse('2026-11-15 14:00:00'));

        // Sesi 1: Hari ini jam 08:00 - 10:00 (Sudah lewat, status CONFIRMED_BY_TUTOR) -> Wajib DIKELUARKAN
        Booking::create([
            'booking_code' => 'TGH-PAST01',
            'student_id' => $this->student->id,
            'tutor_id' => $this->tutorProfile->id,
            'district_id' => $this->district->id,
            'subject_name' => 'Matematika SMA',
            'learning_address' => 'Jl. Banjarsari No. 10',
            'gmaps_link' => 'https://maps.google.com',
            'scheduled_date' => '2026-11-15',
            'start_time' => '08:00:00',
            'end_time' => '10:00:00',
            'total_hours' => 2,
            'total_amount' => 120000,
            'platform_fee' => 20000,
            'tutor_earnings' => 100000,
            'status' => 'CONFIRMED_BY_TUTOR',
            'checkin_pin' => '111111',
        ]);

        // Sesi 2: Hari ini jam 13:00 - 15:00 (Sedang berlangsung, status IN_PROGRESS) -> Wajib TAMPIL
        Booking::create([
            'booking_code' => 'TGH-PROG01',
            'student_id' => $this->student->id,
            'tutor_id' => $this->tutorProfile->id,
            'district_id' => $this->district->id,
            'subject_name' => 'Fisika SMA',
            'learning_address' => 'Jl. Banjarsari No. 10',
            'gmaps_link' => 'https://maps.google.com',
            'scheduled_date' => '2026-11-15',
            'start_time' => '13:00:00',
            'end_time' => '15:00:00',
            'total_hours' => 2,
            'total_amount' => 120000,
            'platform_fee' => 20000,
            'tutor_earnings' => 100000,
            'status' => 'IN_PROGRESS',
            'checkin_pin' => '222222',
        ]);

        // Sesi 3: Hari ini jam 16:00 - 18:00 (Mendatang hari ini, status PAID) -> Wajib TAMPIL
        Booking::create([
            'booking_code' => 'TGH-UPCM01',
            'student_id' => $this->student->id,
            'tutor_id' => $this->tutorProfile->id,
            'district_id' => $this->district->id,
            'subject_name' => 'Kimia SMA',
            'learning_address' => 'Jl. Banjarsari No. 10',
            'gmaps_link' => 'https://maps.google.com',
            'scheduled_date' => '2026-11-15',
            'start_time' => '16:00:00',
            'end_time' => '18:00:00',
            'total_hours' => 2,
            'total_amount' => 120000,
            'platform_fee' => 20000,
            'tutor_earnings' => 100000,
            'status' => 'PAID',
            'checkin_pin' => '333333',
        ]);

        // Sesi 4: Besok jam 09:00 - 11:00 (Mendatang besok, status CONFIRMED) -> Wajib TAMPIL
        Booking::create([
            'booking_code' => 'TGH-TOMO01',
            'student_id' => $this->student->id,
            'tutor_id' => $this->tutorProfile->id,
            'district_id' => $this->district->id,
            'subject_name' => 'Biologi SMA',
            'learning_address' => 'Jl. Banjarsari No. 10',
            'gmaps_link' => 'https://maps.google.com',
            'scheduled_date' => '2026-11-16',
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
            'total_hours' => 2,
            'total_amount' => 120000,
            'platform_fee' => 20000,
            'tutor_earnings' => 100000,
            'status' => 'CONFIRMED_BY_TUTOR',
            'checkin_pin' => '444444',
        ]);

        // Cek dashboard murid
        $response = $this->actingAs($this->student)->get(route('dashboard'));
        $response->assertOk();

        $upcomingBookings = $response->viewData('page')['props']['upcomingBookings'];
        $codes = collect($upcomingBookings)->pluck('booking_code')->toArray();

        $this->assertNotContains('TGH-PAST01', $codes, 'Sesi lewat waktu tidak boleh muncul di upcomingBookings.');
        $this->assertContains('TGH-PROG01', $codes, 'Sesi IN_PROGRESS harus tetap muncul.');
        $this->assertContains('TGH-UPCM01', $codes, 'Sesi mendatang hari ini harus muncul.');
        $this->assertContains('TGH-TOMO01', $codes, 'Sesi mendatang besok harus muncul.');

        // Cek dashboard tentor
        $responseTutor = $this->actingAs($this->tutorUser)->get(route('dashboard'));
        $responseTutor->assertOk();

        $upcomingBookingsTutor = $responseTutor->viewData('page')['props']['upcomingBookings'];
        $codesTutor = collect($upcomingBookingsTutor)->pluck('booking_code')->toArray();

        $this->assertNotContains('TGH-PAST01', $codesTutor, 'Sesi tentor yang lewat waktu tidak boleh muncul di upcomingBookings.');
        $this->assertContains('TGH-PROG01', $codesTutor, 'Sesi tentor IN_PROGRESS harus tetap muncul.');
        $this->assertContains('TGH-UPCM01', $codesTutor, 'Sesi tentor mendatang hari ini harus muncul.');
        $this->assertContains('TGH-TOMO01', $codesTutor, 'Sesi tentor mendatang besok harus muncul.');

        Carbon::setTestNow();
    }
}
