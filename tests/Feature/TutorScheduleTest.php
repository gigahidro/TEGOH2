<?php

namespace Tests\Feature;

use App\Models\AvailabilitySlot;
use App\Models\Booking;
use App\Models\CoverageDistrict;
use App\Models\TutorProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TutorScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_cannot_access_tutor_schedule(): void
    {
        $response = $this->get('/tutor/schedule');
        $response->assertRedirect('/login');
    }

    public function test_tutor_can_view_schedule_with_matrix_and_week_days(): void
    {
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

        // Beri ketersediaan slot hari ini
        $todayDayOfWeek = now()->dayOfWeek;
        AvailabilitySlot::create([
            'tutor_id' => $tutorProfile->id,
            'day_of_week' => $todayDayOfWeek,
            'start_time' => '14:00:00',
            'end_time' => '20:00:00',
            'is_active' => true,
        ]);

        $response = $this->actingAs($tutorUser)->get('/tutor/schedule');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Tutor/Schedule')
            ->has('weekDays', 7)
            ->has('weeklyGrid', 7)
            ->has('dayMatrix')
            ->has('dayBookings')
            ->has('initialSlots', 7)
            ->has('monthYearLabel')
        );
    }

    public function test_tutor_can_update_availability_slots(): void
    {
        $tutorUser = User::factory()->create(['role' => 'TUTOR']);
        $tutorProfile = TutorProfile::create([
            'id' => (string) Str::uuid(),
            'user_id' => $tutorUser->id,
            'university' => 'ITB',
            'major' => 'Teknik Elektro',
            'semester' => 8,
            'subjects' => ['Fisika SMA'],
            'hourly_rate' => 85000,
            'student_card_url' => 'card.jpg',
            'verification_status' => 'APPROVED',
        ]);

        $slotsPayload = [];
        for ($i = 0; $i <= 6; $i++) {
            $slotsPayload[] = [
                'day_of_week' => $i,
                'start_time' => '16:00',
                'end_time' => '21:00',
                'is_active' => $i >= 1 && $i <= 5,
            ];
        }

        $response = $this->actingAs($tutorUser)->post('/tutor/schedule', [
            'slots' => $slotsPayload,
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('availability_slots', [
            'tutor_id' => $tutorProfile->id,
            'day_of_week' => 1,
            'start_time' => '16:00:00',
            'end_time' => '21:00:00',
            'is_active' => 1,
        ]);
    }
}
