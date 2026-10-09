<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\CoverageDistrict;
use App\Models\Dispute;
use App\Models\Transaction;
use App\Models\TutorProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AutoReleaseEscrowTest extends TestCase
{
    use RefreshDatabase;

    public function test_auto_release_command_releases_eligible_bookings(): void
    {
        $district = CoverageDistrict::create([
            'id' => (string) Str::uuid(),
            'province' => 'DKI Jakarta',
            'city' => 'Jakarta Selatan',
            'district_name' => 'Mampang',
            'is_active' => true,
        ]);

        $student = User::factory()->create(['role' => 'STUDENT', 'district_id' => $district->id]);
        $tutorUser = User::factory()->create(['role' => 'TUTOR']);
        $tutorProfile = TutorProfile::create([
            'id' => (string) Str::uuid(),
            'user_id' => $tutorUser->id,
            'university' => 'UI',
            'major' => 'Fisika',
            'semester' => 8,
            'hourly_rate' => 100000,
            'wallet_balance' => 0,
            'student_card_url' => 'ktm.jpg',
            'verification_status' => 'APPROVED',
        ]);

        // Booking 1: Ended 25 hours ago, PAID status -> Eligible for auto-release
        $bookingEligible = Booking::create([
            'id' => (string) Str::uuid(),
            'booking_code' => 'TGH-ELG01',
            'student_id' => $student->id,
            'tutor_id' => $tutorProfile->id,
            'district_id' => $district->id,
            'subject_name' => 'Fisika SMA',
            'learning_address' => 'Jl. Mampang Prapatan',
            'gmaps_link' => 'https://maps.google.com/?q=mampang',
            'scheduled_date' => now()->subHours(27)->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '12:00:00', // Ended 25 hours ago
            'total_hours' => 2,
            'total_amount' => 205000,
            'platform_fee' => 5000,
            'tutor_earnings' => 200000,
            'status' => 'PAID',
        ]);

        Transaction::create([
            'id' => (string) Str::uuid(),
            'booking_id' => $bookingEligible->id,
            'payment_gateway_ref' => 'REF-ELG01',
            'payment_method' => 'QRIS',
            'amount' => 205000,
            'payment_status' => 'SETTLED',
            'escrow_status' => 'HELD',
        ]);

        // Booking 2: Ended 10 hours ago, PAID status -> Not eligible (less than 24 hours)
        $bookingRecent = Booking::create([
            'id' => (string) Str::uuid(),
            'booking_code' => 'TGH-RCT02',
            'student_id' => $student->id,
            'tutor_id' => $tutorProfile->id,
            'district_id' => $district->id,
            'subject_name' => 'Fisika SMA',
            'learning_address' => 'Jl. Mampang Prapatan',
            'gmaps_link' => 'https://maps.google.com/?q=mampang',
            'scheduled_date' => now()->subHours(12)->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '12:00:00',
            'total_hours' => 2,
            'total_amount' => 205000,
            'platform_fee' => 5000,
            'tutor_earnings' => 200000,
            'status' => 'PAID',
        ]);

        Transaction::create([
            'id' => (string) Str::uuid(),
            'booking_id' => $bookingRecent->id,
            'payment_gateway_ref' => 'REF-RCT02',
            'payment_method' => 'QRIS',
            'amount' => 205000,
            'payment_status' => 'SETTLED',
            'escrow_status' => 'HELD',
        ]);

        // Booking 3: Ended 30 hours ago, but has an active dispute -> Not eligible
        $bookingDisputed = Booking::create([
            'id' => (string) Str::uuid(),
            'booking_code' => 'TGH-DSP03',
            'student_id' => $student->id,
            'tutor_id' => $tutorProfile->id,
            'district_id' => $district->id,
            'subject_name' => 'Fisika SMA',
            'learning_address' => 'Jl. Mampang Prapatan',
            'gmaps_link' => 'https://maps.google.com/?q=mampang',
            'scheduled_date' => now()->subHours(32)->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '12:00:00',
            'total_hours' => 2,
            'total_amount' => 205000,
            'platform_fee' => 5000,
            'tutor_earnings' => 200000,
            'status' => 'DISPUTED',
        ]);

        Transaction::create([
            'id' => (string) Str::uuid(),
            'booking_id' => $bookingDisputed->id,
            'payment_gateway_ref' => 'REF-DSP03',
            'payment_method' => 'QRIS',
            'amount' => 205000,
            'payment_status' => 'SETTLED',
            'escrow_status' => 'HELD',
        ]);

        Dispute::create([
            'booking_id' => $bookingDisputed->id,
            'raised_by' => $student->id,
            'reason' => 'Sengketa aktif sesi.',
            'status' => 'OPEN',
        ]);

        // Run Artisan command
        $this->artisan('bookings:auto-release-escrow')
            ->assertSuccessful();

        // Verify Booking 1 (Eligible)
        $bookingEligible->refresh();
        $this->assertEquals('COMPLETED', $bookingEligible->status);
        $this->assertNotNull($bookingEligible->student_confirmed_at);
        $this->assertNotNull($bookingEligible->tutor_confirmed_at);
        $this->assertEquals('DISBURSED', $bookingEligible->transaction->escrow_status);
        $this->assertNotNull($bookingEligible->transaction->disbursed_at);

        // Verify Booking 2 (Recent - Not eligible)
        $bookingRecent->refresh();
        $this->assertEquals('PAID', $bookingRecent->status);
        $this->assertEquals('HELD', $bookingRecent->transaction->escrow_status);

        // Verify Booking 3 (Disputed - Not eligible)
        $bookingDisputed->refresh();
        $this->assertEquals('DISPUTED', $bookingDisputed->status);
        $this->assertEquals('HELD', $bookingDisputed->transaction->escrow_status);

        // Verify tutor wallet balance received earnings only from bookingEligible (200,000)
        $tutorProfile->refresh();
        $this->assertEquals(200000.00, (float) $tutorProfile->wallet_balance);
    }
}
