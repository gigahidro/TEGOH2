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

    public function test_tutor_can_save_zero_active_slots_and_persists_without_fallback(): void
    {
        $tutorUser = User::factory()->create(['role' => 'TUTOR']);
        $tutorProfile = TutorProfile::create([
            'id' => (string) Str::uuid(),
            'user_id' => $tutorUser->id,
            'university' => 'ITB',
            'major' => 'Fisika',
            'semester' => 7,
            'subjects' => ['Fisika SMA'],
            'hourly_rate' => 85000,
            'student_card_url' => 'card.jpg',
            'verification_status' => 'APPROVED',
        ]);

        // Simpan semua slot dengan is_active = false (0 slot aktif / libur total)
        $slotsPayload = [];
        for ($i = 0; $i <= 6; $i++) {
            $slotsPayload[] = [
                'day_of_week' => $i,
                'start_time' => '15:00',
                'end_time' => '20:00',
                'is_active' => false,
            ];
        }

        $postResponse = $this->actingAs($tutorUser)->post('/tutor/schedule', [
            'slots' => $slotsPayload,
        ]);
        $postResponse->assertSessionHas('success');

        // Pastikan tidak ada slot aktif di database
        $this->assertDatabaseMissing('availability_slots', [
            'tutor_id' => $tutorProfile->id,
            'is_active' => 1,
        ]);

        // Pastikan ada 7 record is_active = 0 sebagai penanda sudah dikonfigurasi
        $this->assertEquals(
            7,
            AvailabilitySlot::where('tutor_id', $tutorProfile->id)->where('is_active', false)->count()
        );

        // Ambil halaman jadwal tutor dan pastikan tidak ada fallback 10 slot aktif
        $getResponse = $this->actingAs($tutorUser)->get('/tutor/schedule');
        $getResponse->assertOk();
        $getResponse->assertInertia(function (Assert $page) {
            $page->component('Tutor/Schedule')
                ->where('initialSlots', function ($slots) {
                    // Semua slot harus is_active = false
                    foreach ($slots as $slot) {
                        if ($slot['is_active']) {
                            return false;
                        }
                    }
                    return true;
                })
                ->where('weeklyGrid', function ($weeklyGrid) {
                    // Semua blok waktu di weeklyGrid harus is_active = false
                    foreach ($weeklyGrid as $day) {
                        foreach ($day['blocks'] as $block) {
                            if ($block['is_active']) {
                                return false;
                            }
                        }
                    }
                    return true;
                });
        });
    }
}
