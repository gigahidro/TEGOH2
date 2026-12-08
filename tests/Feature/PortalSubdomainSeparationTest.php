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

class PortalSubdomainSeparationTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_domain_renders_gateway_hub(): void
    {
        $response = $this->withHeaders(['Host' => 'tegoh.id'])->get('https://tegoh.id/');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Landing/Gateway')
            ->where('portal.current', 'gateway')
            ->where('portal.isLocked', false)
        );
    }

    public function test_student_and_tutor_subdomains_render_dedicated_landings(): void
    {
        $studentRes = $this->withHeaders(['Host' => 'murid.tegoh.id'])->get('https://murid.tegoh.id/');
        $studentRes->assertOk();
        $studentRes->assertInertia(fn (Assert $page) => $page
            ->component('Landing/Student')
            ->where('portal.current', 'student')
            ->where('portal.lockedRole', 'STUDENT')
            ->where('portal.isLocked', true)
        );

        $tutorRes = $this->withHeaders(['Host' => 'tentor.tegoh.id'])->get('https://tentor.tegoh.id/');
        $tutorRes->assertOk();
        $tutorRes->assertInertia(fn (Assert $page) => $page
            ->component('Landing/Tutor')
            ->where('portal.current', 'tutor')
            ->where('portal.lockedRole', 'TUTOR')
            ->where('portal.isLocked', true)
        );
    }

    public function test_gateway_redirects_auth_and_portal_paths_to_subdomains(): void
    {
        $this->withHeaders(['Host' => 'tegoh.id'])
            ->get('https://tegoh.id/login?role=TUTOR')
            ->assertRedirect('https://tentor.tegoh.id/login?role=TUTOR');

        $this->withHeaders(['Host' => 'tegoh.id'])
            ->get('https://tegoh.id/register')
            ->assertRedirect('https://murid.tegoh.id/register');
    }

    public function test_cross_role_users_are_redirected_to_their_own_subdomain_and_blocked_from_opposite_routes(): void
    {
        $student = User::factory()->create(['role' => 'STUDENT']);
        $tutor = User::factory()->create(['role' => 'TUTOR']);

        // Tutor visiting student subdomain gets redirected to tutor subdomain
        $this->actingAs($tutor)
            ->withHeaders(['Host' => 'murid.tegoh.id'])
            ->get('https://murid.tegoh.id/dashboard')
            ->assertRedirect('https://tentor.tegoh.id/dashboard');

        // Student visiting tutor subdomain gets redirected to student subdomain
        $this->actingAs($student)
            ->withHeaders(['Host' => 'tentor.tegoh.id'])
            ->get('https://tentor.tegoh.id/dashboard')
            ->assertRedirect('https://murid.tegoh.id/dashboard');

        // Student cannot access tutor-only routes on student portal
        $this->actingAs($student)
            ->withHeaders(['Host' => 'murid.tegoh.id'])
            ->get('https://murid.tegoh.id/tutor/schedule')
            ->assertForbidden();

        // Tutor cannot access student-only routes on tutor portal
        $this->actingAs($tutor)
            ->withHeaders(['Host' => 'tentor.tegoh.id'])
            ->get('https://tentor.tegoh.id/wallet')
            ->assertForbidden();
    }

    public function test_locked_subdomain_rejects_wrong_role_login_even_without_role_payload(): void
    {
        $tutor = User::factory()->create(['role' => 'TUTOR']);
        $student = User::factory()->create(['role' => 'STUDENT']);

        $this->withHeaders(['Host' => 'murid.tegoh.id'])
            ->post('https://murid.tegoh.id/login', [
                'email' => $tutor->email,
                'password' => 'password',
            ])
            ->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->withHeaders(['Host' => 'tentor.tegoh.id'])
            ->post('https://tentor.tegoh.id/login', [
                'email' => $student->email,
                'password' => 'password',
            ])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_booking_show_renders_separate_tutor_and_student_views_with_zero_trust_pin(): void
    {
        $district = CoverageDistrict::create([
            'id' => (string) Str::uuid(),
            'province' => 'Jawa Tengah',
            'city' => 'Surakarta',
            'district_name' => 'Laweyan',
            'is_active' => true,
        ]);

        $student = User::factory()->create(['role' => 'STUDENT', 'district_id' => $district->id]);
        $tutorUser = User::factory()->create(['role' => 'TUTOR']);
        $tutorProfile = TutorProfile::create([
            'id' => (string) Str::uuid(),
            'user_id' => $tutorUser->id,
            'university' => 'UNS',
            'major' => 'Fisika',
            'semester' => 6,
            'student_card_url' => 'ktm.jpg',
            'hourly_rate' => 50000,
            'subjects' => ['Fisika SMA'],
            'verification_status' => 'APPROVED',
        ]);

        $booking = Booking::create([
            'id' => (string) Str::uuid(),
            'booking_code' => 'TGH-TEST-001',
            'student_id' => $student->id,
            'tutor_id' => $tutorProfile->id,
            'district_id' => $district->id,
            'subject_name' => 'Fisika SMA',
            'scheduled_date' => now()->addDays(2)->toDateString(),
            'start_time' => '16:00:00',
            'end_time' => '18:00:00',
            'total_hours' => 2,
            'total_amount' => 120000,
            'platform_fee' => 20000,
            'tutor_earnings' => 100000,
            'status' => 'PAID',
            'checkin_pin' => '123456',
            'learning_address' => 'Jl. Slamet Riyadi, Laweyan',
            'gmaps_link' => 'https://maps.google.com/?q=-7.5600,110.8000',
        ]);

        // Student sees Student/Booking/Show with PIN
        $this->actingAs($student)
            ->withHeaders(['Host' => 'murid.tegoh.id'])
            ->get("https://murid.tegoh.id/booking/{$booking->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Student/Booking/Show')
                ->where('booking.checkin_pin', '123456')
            );

        // Tutor sees Tutor/Booking/Show with PIN strictly hidden
        $this->actingAs($tutorUser)
            ->withHeaders(['Host' => 'tentor.tegoh.id'])
            ->get("https://tentor.tegoh.id/booking/{$booking->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Tutor/Booking/Show')
                ->where('booking.checkin_pin', null)
            );
    }
}
