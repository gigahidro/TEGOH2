<?php

namespace Tests\Feature;

use App\Actions\Users\DeleteUserAction;
use App\Models\AvailabilitySlot;
use App\Models\Booking;
use App\Models\ChatMessage;
use App\Models\CoverageDistrict;
use App\Models\TutorProfile;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DeleteUserTest extends TestCase
{
    use RefreshDatabase;

    protected DeleteUserAction $deleteUserAction;

    protected function setUp(): void
    {
        parent::setUp();
        $this->deleteUserAction = app(DeleteUserAction::class);
    }

    public function test_admin_cannot_delete_themselves(): void
    {
        $admin = User::factory()->create(['role' => 'ADMIN']);

        $this->expectException(ValidationException::class);
        $this->deleteUserAction->execute($admin, $admin);

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_student_with_active_booking_cannot_be_deleted(): void
    {
        $admin = User::factory()->create(['role' => 'ADMIN']);
        $student = User::factory()->create(['role' => 'STUDENT']);

        $district = CoverageDistrict::create([
            'province' => 'Jawa Tengah',
            'city' => 'Surakarta',
            'district_name' => 'Banjarsari',
            'is_active' => true,
        ]);

        $tutorUser = User::factory()->create(['role' => 'TUTOR']);
        $tutorProfile = TutorProfile::create([
            'id' => (string) Str::uuid(),
            'user_id' => $tutorUser->id,
            'university' => 'UNS',
            'major' => 'Pendidikan Matematika',
            'semester' => 6,
            'hourly_rate' => 60000,
            'student_card_url' => 'ktm.jpg',
            'verification_status' => 'APPROVED',
        ]);

        Booking::create([
            'id' => (string) Str::uuid(),
            'booking_code' => 'TGH-ACT01',
            'student_id' => $student->id,
            'tutor_id' => $tutorProfile->id,
            'district_id' => $district->id,
            'subject_name' => 'Matematika SMP',
            'learning_address' => 'Jl. Slamet Riyadi',
            'gmaps_link' => 'https://maps.google.com/?q=solo',
            'scheduled_date' => now()->addDays(2)->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '12:00:00',
            'total_hours' => 2,
            'total_amount' => 125000,
            'platform_fee' => 5000,
            'tutor_earnings' => 120000,
            'status' => 'PAID',
        ]);

        $this->assertTrue($student->hasActiveBookings());

        $this->expectException(ValidationException::class);
        $this->deleteUserAction->execute($student, $admin);

        $this->assertDatabaseHas('users', ['id' => $student->id]);
    }

    public function test_tutor_with_active_booking_cannot_be_deleted(): void
    {
        $admin = User::factory()->create(['role' => 'ADMIN']);
        $student = User::factory()->create(['role' => 'STUDENT']);

        $district = CoverageDistrict::create([
            'province' => 'Jawa Tengah',
            'city' => 'Surakarta',
            'district_name' => 'Laweyan',
            'is_active' => true,
        ]);

        $tutorUser = User::factory()->create(['role' => 'TUTOR']);
        $tutorProfile = TutorProfile::create([
            'id' => (string) Str::uuid(),
            'user_id' => $tutorUser->id,
            'university' => 'UNS',
            'major' => 'Fisika',
            'semester' => 7,
            'hourly_rate' => 70000,
            'student_card_url' => 'ktm.jpg',
            'verification_status' => 'APPROVED',
        ]);

        Booking::create([
            'id' => (string) Str::uuid(),
            'booking_code' => 'TGH-ACT02',
            'student_id' => $student->id,
            'tutor_id' => $tutorProfile->id,
            'district_id' => $district->id,
            'subject_name' => 'Fisika SMA',
            'learning_address' => 'Jl. Radjiman',
            'gmaps_link' => 'https://maps.google.com/?q=solo',
            'scheduled_date' => now()->toDateString(),
            'start_time' => '14:00:00',
            'end_time' => '16:00:00',
            'total_hours' => 2,
            'total_amount' => 145000,
            'platform_fee' => 5000,
            'tutor_earnings' => 140000,
            'status' => 'IN_PROGRESS',
        ]);

        $this->assertTrue($tutorUser->hasActiveBookings());

        $this->expectException(ValidationException::class);
        $this->deleteUserAction->execute($tutorUser, $admin);

        $this->assertDatabaseHas('users', ['id' => $tutorUser->id]);
    }

    public function test_safe_student_without_bookings_is_deleted_cleanly(): void
    {
        $admin = User::factory()->create(['role' => 'ADMIN']);
        $student = User::factory()->create(['role' => 'STUDENT']);

        $this->assertFalse($student->hasActiveBookings());

        $this->deleteUserAction->execute($student, $admin);

        $this->assertDatabaseMissing('users', ['id' => $student->id]);
    }

    public function test_safe_tutor_with_profile_slots_and_areas_is_deleted_cleanly(): void
    {
        $admin = User::factory()->create(['role' => 'ADMIN']);
        $tutorUser = User::factory()->create(['role' => 'TUTOR']);

        $district = CoverageDistrict::create([
            'province' => 'Jawa Tengah',
            'city' => 'Surakarta',
            'district_name' => 'Jebres',
            'is_active' => true,
        ]);

        $tutorProfile = TutorProfile::create([
            'id' => (string) Str::uuid(),
            'user_id' => $tutorUser->id,
            'university' => 'UNS',
            'major' => 'Kimia',
            'semester' => 5,
            'hourly_rate' => 65000,
            'student_card_url' => 'ktm.jpg',
            'verification_status' => 'PENDING',
        ]);

        AvailabilitySlot::create([
            'id' => (string) Str::uuid(),
            'tutor_id' => $tutorProfile->id,
            'day_of_week' => 1,
            'start_time' => '08:00:00',
            'end_time' => '10:00:00',
            'is_active' => true,
        ]);

        DB::table('tutor_coverage_areas')->insert([
            'id' => (string) Str::uuid(),
            'tutor_id' => $tutorProfile->id,
            'district_id' => $district->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertFalse($tutorUser->hasActiveBookings());

        $this->deleteUserAction->execute($tutorUser, $admin);

        $this->assertDatabaseMissing('users', ['id' => $tutorUser->id]);
        $this->assertDatabaseMissing('tutor_profiles', ['id' => $tutorProfile->id]);
        $this->assertDatabaseMissing('availability_slots', ['tutor_id' => $tutorProfile->id]);
        $this->assertDatabaseMissing('tutor_coverage_areas', ['tutor_id' => $tutorProfile->id]);
    }

    public function test_user_with_wallet_transactions_and_chat_messages_is_deleted_cleanly(): void
    {
        $admin = User::factory()->create(['role' => 'ADMIN']);
        $student = User::factory()->create(['role' => 'STUDENT']);

        $district = CoverageDistrict::create([
            'province' => 'Jawa Tengah',
            'city' => 'Surakarta',
            'district_name' => 'Pasar Kliwon',
            'is_active' => true,
        ]);

        $tutorUser = User::factory()->create(['role' => 'TUTOR']);
        $tutorProfile = TutorProfile::create([
            'id' => (string) Str::uuid(),
            'user_id' => $tutorUser->id,
            'university' => 'UNS',
            'major' => 'Biologi',
            'semester' => 6,
            'hourly_rate' => 60000,
            'student_card_url' => 'ktm.jpg',
            'verification_status' => 'APPROVED',
        ]);

        $booking = Booking::create([
            'id' => (string) Str::uuid(),
            'booking_code' => 'TGH-PAST01',
            'student_id' => $student->id,
            'tutor_id' => $tutorProfile->id,
            'district_id' => $district->id,
            'subject_name' => 'Biologi SMP',
            'learning_address' => 'Jl. Veteran',
            'gmaps_link' => 'https://maps.google.com/?q=solo',
            'scheduled_date' => now()->subDays(5)->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '12:00:00',
            'total_hours' => 2,
            'total_amount' => 125000,
            'platform_fee' => 5000,
            'tutor_earnings' => 120000,
            'status' => 'COMPLETED',
        ]);

        ChatMessage::create([
            'id' => (string) Str::uuid(),
            'booking_id' => $booking->id,
            'sender_id' => $student->id,
            'message' => 'Halo tentor',
            'is_read' => true,
        ]);

        WalletTransaction::create([
            'id' => (string) Str::uuid(),
            'user_id' => $student->id,
            'type' => 'DEPOSIT',
            'amount' => 100000,
            'balance_before' => 0,
            'balance_after' => 100000,
            'status' => 'COMPLETED',
            'reference_type' => 'MANUAL',
            'reference_id' => 'MANUAL-01',
            'description' => 'Top up manual',
        ]);

        $this->assertFalse($student->hasActiveBookings());

        $this->deleteUserAction->execute($student, $admin);

        $this->assertDatabaseMissing('users', ['id' => $student->id]);
        $this->assertDatabaseMissing('wallet_transactions', ['user_id' => $student->id]);
        $this->assertDatabaseMissing('chat_messages', ['sender_id' => $student->id]);
        $this->assertDatabaseMissing('bookings', ['id' => $booking->id]);
    }
}
