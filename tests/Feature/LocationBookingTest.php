<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\CoverageDistrict;
use App\Models\TutorProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class LocationBookingTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_saves_latitude_and_longitude_accurately(): void
    {
        $district = CoverageDistrict::create([
            'id' => (string) Str::uuid(),
            'province' => 'Jawa Tengah',
            'city' => 'Surakarta',
            'district_name' => 'Surakarta Kota',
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
            'university' => 'Universitas Sebelas Maret',
            'major' => 'Matematika',
            'semester' => 6,
            'subjects' => ['Matematika SMA'],
            'hourly_rate' => 75000,
            'student_card_url' => 'ktm.jpg',
            'verification_status' => 'APPROVED',
        ]);

        $response = $this->actingAs($student)->post(route('student.booking.store'), [
            'tutor_id' => $tutorProfile->id,
            'district_id' => $district->id,
            'subject_name' => 'Matematika SMA',
            'learning_address' => 'Jl. Slamet Riyadi No. 1',
            'latitude' => -7.55611000,
            'longitude' => 110.83167000,
            'gmaps_link' => 'https://www.google.com/maps?q=-7.55611,110.83167',
            'scheduled_date' => now()->addDay()->toDateString(),
            'start_time' => '15:00',
            'duration_hours' => 2,
        ]);

        $response->assertSessionHasNoErrors();

        $booking = Booking::first();

        $this->assertNotNull($booking);
        $this->assertEquals(-7.55611, $booking->latitude);
        $this->assertEquals(110.83167, $booking->longitude);
        $this->assertEquals('https://www.google.com/maps?q=-7.55611,110.83167', $booking->gmaps_link);
    }

    public function test_gmaps_link_with_query_parameters_passes_validation(): void
    {
        $district = CoverageDistrict::create([
            'id' => (string) Str::uuid(),
            'province' => 'Jawa Tengah',
            'city' => 'Surakarta',
            'district_name' => 'Surakarta Kota',
            'is_active' => true,
        ]);

        $student = User::factory()->create([
            'role' => 'STUDENT',
            'district_id' => $district->id,
        ]);

        $validLinks = [
            'https://www.google.com/maps?q=-7.55611,110.83167',
            'https://maps.google.com/?q=solo',
            'https://maps.app.goo.gl/abcdef',
            'https://goo.gl/maps/xyz',
            'https://google.com/maps/place/Monas/@-6.1753924,106.8249641,17z',
        ];

        foreach ($validLinks as $index => $link) {
            $tutorUser = User::factory()->create(['role' => 'TUTOR']);
            $tutorProfile = TutorProfile::create([
                'id' => (string) Str::uuid(),
                'user_id' => $tutorUser->id,
                'university' => 'Universitas Sebelas Maret',
                'major' => 'Matematika',
                'semester' => 6,
                'subjects' => ['Matematika SMA'],
                'hourly_rate' => 75000,
                'student_card_url' => 'ktm.jpg',
                'verification_status' => 'APPROVED',
            ]);

            $response = $this->actingAs($student)->post(route('student.booking.store'), [
                'tutor_id' => $tutorProfile->id,
                'district_id' => $district->id,
                'subject_name' => 'Matematika SMA',
                'learning_address' => 'Jl. Slamet Riyadi No. 1',
                'gmaps_link' => $link,
                'scheduled_date' => now()->addDays($index + 1)->toDateString(),
                'start_time' => '15:00',
                'duration_hours' => 2,
            ]);

            $response->assertSessionHasNoErrors();
        }
    }

    public function test_gmaps_link_is_automatically_generated_if_empty_but_coordinates_present(): void
    {
        $district = CoverageDistrict::create([
            'id' => (string) Str::uuid(),
            'province' => 'Jawa Tengah',
            'city' => 'Surakarta',
            'district_name' => 'Surakarta Kota',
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
            'university' => 'Universitas Sebelas Maret',
            'major' => 'Matematika',
            'semester' => 6,
            'subjects' => ['Matematika SMA'],
            'hourly_rate' => 75000,
            'student_card_url' => 'ktm.jpg',
            'verification_status' => 'APPROVED',
        ]);

        $response = $this->actingAs($student)->post(route('student.booking.store'), [
            'tutor_id' => $tutorProfile->id,
            'district_id' => $district->id,
            'subject_name' => 'Matematika SMA',
            'learning_address' => 'Jl. Slamet Riyadi No. 120',
            'latitude' => -7.55611000,
            'longitude' => 110.83167000,
            'gmaps_link' => '', // Dikosongkan
            'scheduled_date' => now()->addDay()->toDateString(),
            'start_time' => '16:00',
            'duration_hours' => 2,
        ]);

        $response->assertSessionHasNoErrors();

        $booking = Booking::where('start_time', '16:00:00')->first();
        $this->assertNotNull($booking);
        $this->assertEquals('https://www.google.com/maps?q=-7.55611,110.83167', $booking->gmaps_link);
    }
}
