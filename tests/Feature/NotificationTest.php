<?php

namespace Tests\Feature;

use App\Actions\Bookings\ConfirmBookingAction;
use App\Actions\Disputes\RaiseDisputeAction;
use App\Actions\Payouts\ProcessPayoutAction;
use App\Models\Booking;
use App\Models\CoverageDistrict;
use App\Models\Payout;
use App\Models\Transaction;
use App\Models\TutorProfile;
use App\Models\User;
use App\Notifications\BookingConfirmedNotification;
use App\Notifications\BookingPaidNotification;
use App\Notifications\DisputeNotification;
use App\Notifications\PayoutApprovedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_fetch_notifications_json(): void
    {
        $user = User::factory()->create(['role' => 'STUDENT']);

        $user->notify(new BookingConfirmedNotification(new Booking([
            'id' => (string) Str::uuid(),
            'subject_name' => 'Matematika',
        ])));

        $response = $this->actingAs($user)->getJson('/notifications');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'notifications' => [
                    '*' => ['id', 'type', 'data', 'read_at', 'created_at']
                ],
                'unread_count',
            ]);

        $this->assertEquals(1, $response->json('unread_count'));
        $this->assertCount(1, $response->json('notifications'));
    }

    public function test_can_mark_single_notification_as_read(): void
    {
        $user = User::factory()->create(['role' => 'STUDENT']);

        $user->notify(new BookingConfirmedNotification(new Booking([
            'id' => (string) Str::uuid(),
            'subject_name' => 'Fisika',
        ])));

        $notification = $user->notifications()->first();

        $response = $this->actingAs($user)->postJson("/notifications/{$notification->id}/read");

        $response->assertStatus(200)
            ->assertJson(['status' => 'success']);

        $this->assertEquals(0, $user->fresh()->unreadNotifications()->count());
    }

    public function test_can_mark_all_notifications_as_read(): void
    {
        $user = User::factory()->create(['role' => 'STUDENT']);

        $user->notify(new BookingConfirmedNotification(new Booking([
            'id' => (string) Str::uuid(),
            'subject_name' => 'Fisika 1',
        ])));
        $user->notify(new BookingConfirmedNotification(new Booking([
            'id' => (string) Str::uuid(),
            'subject_name' => 'Fisika 2',
        ])));

        $this->assertEquals(2, $user->unreadNotifications()->count());

        $response = $this->actingAs($user)->postJson('/notifications/read-all');

        $response->assertStatus(200)
            ->assertJson(['status' => 'success']);

        $this->assertEquals(0, $user->fresh()->unreadNotifications()->count());
    }

    public function test_notification_generated_on_payment_and_confirmation(): void
    {
        $district = CoverageDistrict::create([
            'id' => (string) Str::uuid(),
            'province' => 'DKI Jakarta',
            'city' => 'Jakarta Selatan',
            'district_name' => 'Tebet',
            'is_active' => true,
        ]);

        $student = User::factory()->create(['role' => 'STUDENT', 'district_id' => $district->id]);
        $tutorUser = User::factory()->create(['role' => 'TUTOR']);
        $tutorProfile = TutorProfile::create([
            'id' => (string) Str::uuid(),
            'user_id' => $tutorUser->id,
            'university' => 'UI',
            'major' => 'Matematika',
            'semester' => 6,
            'subjects' => ['Matematika SMA'],
            'hourly_rate' => 100000,
            'student_card_url' => 'ktm.jpg',
            'verification_status' => 'APPROVED',
        ]);

        $booking = Booking::create([
            'id' => (string) Str::uuid(),
            'booking_code' => 'TGH-TEST1',
            'student_id' => $student->id,
            'tutor_id' => $tutorProfile->id,
            'district_id' => $district->id,
            'subject_name' => 'Matematika SMA',
            'learning_address' => 'Jl. Tebet Barat No. 10',
            'gmaps_link' => 'https://maps.google.com/?q=tebet',
            'scheduled_date' => now()->addDays(2),
            'start_time' => '10:00:00',
            'end_time' => '12:00:00',
            'total_hours' => 2,
            'total_amount' => 200000,
            'platform_fee' => 20000,
            'tutor_earnings' => 180000,
            'status' => 'PENDING_PAYMENT',
            'checkin_pin' => '123456',
        ]);

        Transaction::create([
            'booking_id' => $booking->id,
            'payment_gateway_ref' => $booking->booking_code,
            'payment_method' => 'MIDTRANS_SNAP',
            'amount' => 200000,
            'payment_status' => 'UNPAID',
            'escrow_status' => 'HELD',
        ]);

        // 1. Test Payment (mockPay) triggers BookingPaidNotification for tutor
        $this->actingAs($student)->post("/booking/{$booking->id}/mock-pay");

        $this->assertEquals(1, $tutorUser->notifications()->count());
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $tutorUser->id,
            'type' => BookingPaidNotification::class,
        ]);

        // 2. Test Confirmation triggers BookingConfirmedNotification for student
        $booking->update(['status' => 'PAID']);
        app(ConfirmBookingAction::class)->execute($booking, $student);

        $this->assertEquals(1, $student->notifications()->count());
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $student->id,
            'type' => BookingConfirmedNotification::class,
        ]);
    }

    public function test_dispute_notification_is_generated_for_other_party_and_admin(): void
    {
        $district = CoverageDistrict::create([
            'id' => (string) Str::uuid(),
            'province' => 'DKI Jakarta',
            'city' => 'Jakarta Selatan',
            'district_name' => 'Tebet',
            'is_active' => true,
        ]);

        $admin = User::factory()->create(['role' => 'ADMIN']);
        $student = User::factory()->create(['role' => 'STUDENT', 'district_id' => $district->id]);
        $tutorUser = User::factory()->create(['role' => 'TUTOR']);
        $tutorProfile = TutorProfile::create([
            'id' => (string) Str::uuid(),
            'user_id' => $tutorUser->id,
            'university' => 'UI',
            'major' => 'Fisika',
            'semester' => 8,
            'subjects' => ['Fisika SMA'],
            'hourly_rate' => 100000,
            'student_card_url' => 'ktm.jpg',
            'verification_status' => 'APPROVED',
        ]);

        $booking = Booking::create([
            'id' => (string) Str::uuid(),
            'booking_code' => 'TGH-DISPUTE1',
            'student_id' => $student->id,
            'tutor_id' => $tutorProfile->id,
            'district_id' => $district->id,
            'subject_name' => 'Fisika SMA',
            'learning_address' => 'Jl. Tebet No. 5',
            'gmaps_link' => 'https://maps.google.com/?q=tebet',
            'scheduled_date' => now()->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '12:00:00',
            'total_hours' => 2,
            'total_amount' => 200000,
            'platform_fee' => 20000,
            'tutor_earnings' => 180000,
            'status' => 'PAID',
            'checkin_pin' => '654321',
        ]);

        app(RaiseDisputeAction::class)->execute($booking, $student, 'Tentor tidak hadir di lokasi bimbingan.');

        $this->assertEquals(1, $tutorUser->notifications()->count());
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $tutorUser->id,
            'type' => DisputeNotification::class,
        ]);

        $this->assertEquals(1, $admin->notifications()->count());
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $admin->id,
            'type' => DisputeNotification::class,
        ]);
    }

    public function test_payout_approved_notification_is_generated_on_approval(): void
    {
        $tutorUser = User::factory()->create(['role' => 'TUTOR']);
        $tutorProfile = TutorProfile::create([
            'id' => (string) Str::uuid(),
            'user_id' => $tutorUser->id,
            'university' => 'ITB',
            'major' => 'Informatika',
            'semester' => 7,
            'subjects' => ['Informatika SMA'],
            'hourly_rate' => 120000,
            'student_card_url' => 'ktm.jpg',
            'verification_status' => 'APPROVED',
            'wallet_balance' => 500000,
        ]);

        $payout = Payout::create([
            'id' => (string) Str::uuid(),
            'tutor_id' => $tutorProfile->id,
            'amount' => 200000,
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_name' => 'Tentor Hebat',
            'status' => 'PENDING',
            'requested_at' => now(),
        ]);

        app(ProcessPayoutAction::class)->execute($payout, 'APPROVE');

        $this->assertEquals(1, $tutorUser->notifications()->count());
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $tutorUser->id,
            'type' => PayoutApprovedNotification::class,
        ]);
    }
}
