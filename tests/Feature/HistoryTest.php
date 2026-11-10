<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\CoverageDistrict;
use App\Models\TutorProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_history_screen_requires_authentication(): void
    {
        $response = $this->get('/history');
        $response->assertRedirect('/login');
    }

    public function test_student_can_view_history_screen(): void
    {
        $district = CoverageDistrict::create([
            'id' => (string) Str::uuid(),
            'province' => 'DKI Jakarta',
            'city' => 'Jakarta Selatan',
            'district_name' => 'Tebet',
            'is_active' => true,
        ]);

        $student = User::factory()->create([
            'role' => 'STUDENT',
            'district_id' => $district->id,
        ]);

        $tutorUser = User::factory()->create(['role' => 'TUTOR']);
        $tutorProfile = TutorProfile::create([
            'id' => (string) Str::uuid(),
            'user_id' => $tutorUser->id,
            'university' => 'Universitas Indonesia',
            'major' => 'Matematika',
            'semester' => 6,
            'subjects' => ['Matematika SMA'],
            'hourly_rate' => 75000,
            'student_card_url' => 'card.jpg',
            'verification_status' => 'APPROVED',
        ]);

        // Sesi selesai
        Booking::create([
            'id' => (string) Str::uuid(),
            'booking_code' => 'TGO-TEST1',
            'student_id' => $student->id,
            'tutor_id' => $tutorProfile->id,
            'district_id' => $district->id,
            'subject_name' => 'Matematika SMA',
            'learning_address' => 'Jl. Tebet No. 1',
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

        $response = $this->actingAs($student)->get('/history');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('History/Index')
            ->has('bookings', 1)
            ->where('counts.all', 1)
            ->where('counts.completed', 1)
            ->where('isTutor', false)
        );
    }

    public function test_tutor_can_view_history_screen(): void
    {
        $tutorUser = User::factory()->create(['role' => 'TUTOR']);
        $tutorProfile = TutorProfile::create([
            'id' => (string) Str::uuid(),
            'user_id' => $tutorUser->id,
            'university' => 'ITB',
            'major' => 'Fisika',
            'semester' => 8,
            'subjects' => ['Fisika SMA'],
            'hourly_rate' => 80000,
            'student_card_url' => 'card.jpg',
            'verification_status' => 'APPROVED',
        ]);

        $response = $this->actingAs($tutorUser)->get('/history');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('History/Index')
            ->where('isTutor', true)
        );
    }

    public function test_history_screen_excludes_upcoming_active_sessions(): void
    {
        $district = CoverageDistrict::create([
            'id' => (string) Str::uuid(),
            'province' => 'DKI Jakarta',
            'city' => 'Jakarta Selatan',
            'district_name' => 'Tebet',
            'is_active' => true,
        ]);

        $student = User::factory()->create([
            'role' => 'STUDENT',
            'district_id' => $district->id,
        ]);

        $tutorUser = User::factory()->create(['role' => 'TUTOR']);
        $tutorProfile = TutorProfile::create([
            'id' => (string) Str::uuid(),
            'user_id' => $tutorUser->id,
            'university' => 'Universitas Indonesia',
            'major' => 'Biologi',
            'semester' => 6,
            'subjects' => ['Biologi SMA'],
            'hourly_rate' => 75000,
            'student_card_url' => 'card.jpg',
            'verification_status' => 'APPROVED',
        ]);

        // Sesi mendatang aktif (PAID) besok - HARUS DIEKSKLUSI dari History
        Booking::create([
            'id' => (string) Str::uuid(),
            'booking_code' => 'TGO-UPCOMING1',
            'student_id' => $student->id,
            'tutor_id' => $tutorProfile->id,
            'district_id' => $district->id,
            'subject_name' => 'Biologi SMA',
            'learning_address' => 'Jl. Tebet No. 2',
            'gmaps_link' => 'https://maps.google.com',
            'scheduled_date' => now()->addDays(2)->toDateString(),
            'start_time' => '15:00',
            'end_time' => '17:00',
            'total_hours' => 2,
            'total_amount' => 150000,
            'platform_fee' => 15000,
            'tutor_earnings' => 135000,
            'status' => 'PAID',
        ]);

        // Sesi selesai (COMPLETED) kemarin - HARUS MUNCUL di History
        Booking::create([
            'id' => (string) Str::uuid(),
            'booking_code' => 'TGO-COMPLETED1',
            'student_id' => $student->id,
            'tutor_id' => $tutorProfile->id,
            'district_id' => $district->id,
            'subject_name' => 'Biologi SMA',
            'learning_address' => 'Jl. Tebet No. 1',
            'gmaps_link' => 'https://maps.google.com',
            'scheduled_date' => now()->subDay()->toDateString(),
            'start_time' => '10:00',
            'end_time' => '12:00',
            'total_hours' => 2,
            'total_amount' => 150000,
            'platform_fee' => 15000,
            'tutor_earnings' => 135000,
            'status' => 'COMPLETED',
        ]);

        $response = $this->actingAs($student)->get('/history');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('History/Index')
            ->has('bookings', 1)
            ->where('bookings.0.booking_code', 'TGO-COMPLETED1')
            ->where('counts.all', 1)
            ->where('counts.completed', 1)
            ->where('counts.cancelled', 0)
        );
    }
}
