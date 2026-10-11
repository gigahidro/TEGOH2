<?php

namespace Tests\Feature;

use App\Models\CoverageDistrict;
use App\Models\TutorProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WelcomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_renders_with_districts_and_featured_tutors(): void
    {
        // 1. Create districts
        CoverageDistrict::create([
            'district_name' => 'Banjarsari',
            'city' => 'Surakarta',
            'province' => 'Jawa Tengah',
            'is_active' => true,
        ]);

        CoverageDistrict::create([
            'district_name' => 'Jebres',
            'city' => 'Surakarta',
            'province' => 'Jawa Tengah',
            'is_active' => true,
        ]);

        // 2. Create verified tutor
        $tutorUser = User::factory()->create([
            'name' => 'Budi Santoso, S.Pd',
            'role' => 'TUTOR',
        ]);

        TutorProfile::create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'user_id' => $tutorUser->id,
            'university' => 'Universitas Sebelas Maret',
            'major' => 'Pendidikan Matematika',
            'semester' => 6,
            'student_card_url' => 'ktm.jpg',
            'hourly_rate' => 75000,
            'subjects' => ['Matematika SMA', 'Fisika SMA'],
            'verification_status' => 'APPROVED',
            'rating_avg' => 5.0,
            'total_reviews' => 12,
            'bio' => 'Pengajar privat spesialis persiapan UTBK dan olimpiade.',
        ]);

        // 3. Make request to public landing page
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Welcome')
            ->has('districts')
            ->has('featuredTutors', 1)
            ->where('featuredTutors.0.name', 'Budi Santoso, S.Pd')
            ->where('featuredTutors.0.hourly_rate', 75000)
            ->where('stats.tutors_count', 1)
        );
    }
}
