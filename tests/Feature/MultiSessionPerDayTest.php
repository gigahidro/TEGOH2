<?php

namespace Tests\Feature;

use App\Models\AvailabilitySlot;
use App\Models\Booking;
use App\Models\CoverageDistrict;
use App\Models\TutorProfile;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MultiSessionPerDayTest extends TestCase
{
    use RefreshDatabase;

    public function test_tutor_profile_displays_multiple_availability_sessions_per_day(): void
    {
        $student = User::factory()->create(['role' => 'STUDENT']);
        $tutorUser = User::factory()->create(['role' => 'TUTOR']);
        $tutorProfile = TutorProfile::create([
            'id' => (string) Str::uuid(),
            'user_id' => $tutorUser->id,
            'university' => 'Institut Teknologi Bandung',
            'major' => 'Fisika',
            'semester' => 7,
            'subjects' => ['Fisika SMA'],
            'hourly_rate' => 85000,
            'student_card_url' => 'card.jpg',
            'verification_status' => 'APPROVED',
        ]);

        // Buat 2 sesi berbeda di hari Senin (day_of_week = 1)
        AvailabilitySlot::create([
            'id' => (string) Str::uuid(),
            'tutor_id' => $tutorProfile->id,
            'day_of_week' => 1,
            'start_time' => '09:00:00',
            'end_time' => '12:00:00',
            'is_active' => true,
        ]);

        AvailabilitySlot::create([
            'id' => (string) Str::uuid(),
            'tutor_id' => $tutorProfile->id,
            'day_of_week' => 1,
            'start_time' => '15:00:00',
            'end_time' => '18:00:00',
            'is_active' => true,
        ]);

        $response = $this->actingAs($student)->get('/tutor/' . $tutorProfile->id);

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Student/TutorProfile')
            ->has('availabilityDays', 7)
            ->where('availabilityDays.0.day_of_week', 1)
            ->where('availabilityDays.0.is_active', true)
            ->where('availabilityDays.0.total_sessions', 2)
            ->where('availabilityDays.0.sessions.0.start_time', '09:00')
            ->where('availabilityDays.0.sessions.0.end_time', '12:00')
            ->where('availabilityDays.0.sessions.1.start_time', '15:00')
            ->where('availabilityDays.0.sessions.1.end_time', '18:00')
        );
    }

    public function test_multiple_bookings_can_exist_on_same_day_without_time_overlap(): void
    {
        $student1 = User::factory()->create(['role' => 'STUDENT']);
        $student2 = User::factory()->create(['role' => 'STUDENT']);
        $tutorUser = User::factory()->create(['role' => 'TUTOR']);
        $tutorProfile = TutorProfile::create([
            'id' => (string) Str::uuid(),
            'user_id' => $tutorUser->id,
            'university' => 'UGM',
            'major' => 'Kimia',
            'semester' => 5,
            'subjects' => ['Kimia SMA'],
            'hourly_rate' => 80000,
            'student_card_url' => 'card.jpg',
            'verification_status' => 'APPROVED',
        ]);

        $district = CoverageDistrict::create([
            'province' => 'Jawa Tengah',
            'city' => 'Surakarta',
            'district_name' => 'Kecamatan Jebres',
            'is_active' => true,
        ]);

        $targetDate = Carbon::tomorrow()->toDateString();

        // Booking 1: Sesi Pagi (09:00 - 11:00) oleh Student 1
        $response1 = $this->actingAs($student1)->post(route('student.booking.store'), [
            'tutor_id' => $tutorProfile->id,
            'subject_name' => 'Kimia SMA',
            'scheduled_date' => $targetDate,
            'start_time' => '09:00',
            'duration_hours' => 2,
            'learning_address' => 'Jl. Jebres No. 1',
            'district_id' => $district->id,
            'gmaps_link' => 'https://maps.app.goo.gl/xyz123',
        ]);

        $response1->assertRedirect();
        $this->assertDatabaseHas('bookings', [
            'student_id' => $student1->id,
            'tutor_id' => $tutorProfile->id,
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
        ]);

        // Booking 2: Sesi Sore (15:00 - 17:00) pada hari yang SAMA oleh Student 2 (Boleh & Berhasil)
        $response2 = $this->actingAs($student2)->post(route('student.booking.store'), [
            'tutor_id' => $tutorProfile->id,
            'subject_name' => 'Kimia SMA',
            'scheduled_date' => $targetDate,
            'start_time' => '15:00',
            'duration_hours' => 2,
            'learning_address' => 'Jl. Jebres No. 2',
            'district_id' => $district->id,
            'gmaps_link' => 'https://maps.app.goo.gl/abc456',
        ]);

        $response2->assertRedirect();
        $this->assertDatabaseHas('bookings', [
            'student_id' => $student2->id,
            'tutor_id' => $tutorProfile->id,
            'start_time' => '15:00:00',
            'end_time' => '17:00:00',
        ]);

        // Booking 3: Jam bentrok (10:00 - 12:00) pada hari yang SAMA (Wajib ditolak)
        $response3 = $this->actingAs($student2)->post(route('student.booking.store'), [
            'tutor_id' => $tutorProfile->id,
            'subject_name' => 'Kimia SMA',
            'scheduled_date' => $targetDate,
            'start_time' => '10:00',
            'duration_hours' => 2,
            'learning_address' => 'Jl. Jebres No. 3',
            'district_id' => $district->id,
            'gmaps_link' => 'https://maps.app.goo.gl/def789',
        ]);

        $response3->assertSessionHasErrors(['start_time']);
    }
}
