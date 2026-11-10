<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\CoverageDistrict;
use App\Models\TutorProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ChatOnlinePresenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_online_detection_logic(): void
    {
        $user = User::factory()->create([
            'last_seen_at' => null,
        ]);

        $this->assertFalse($user->isOnline());
        $this->assertEquals('Offline', $user->last_seen_text);

        // Mark online via Cache
        Cache::put('user-online-' . $user->id, true, now()->addMinutes(3));
        $this->assertTrue($user->isOnline());
        $this->assertEquals('Online', $user->last_seen_text);

        // Clear cache and test last_seen_at past minutes
        Cache::forget('user-online-' . $user->id);
        $user->last_seen_at = now()->subMinutes(10);
        $user->save();

        $this->assertFalse($user->isOnline());
        $this->assertEquals('Aktif 10 mnt lalu', $user->last_seen_text);
    }

    public function test_middleware_and_ping_endpoint_updates_last_activity(): void
    {
        $user = User::factory()->create([
            'last_seen_at' => null,
        ]);

        $this->actingAs($user)->post('/user/ping')
            ->assertOk()
            ->assertJson(['status' => 'ok', 'online' => true]);

        $this->assertTrue(Cache::has('user-online-' . $user->id));
        $this->assertNotNull($user->fresh()->last_seen_at);
    }

    public function test_chat_partner_status_endpoint_returns_real_presence(): void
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
            'last_seen_at' => null,
        ]);

        $tutorUser = User::factory()->create([
            'role' => 'TUTOR',
            'last_seen_at' => null,
        ]);

        $tutorProfile = TutorProfile::create([
            'id' => (string) Str::uuid(),
            'user_id' => $tutorUser->id,
            'university' => 'UI',
            'major' => 'Informatika',
            'semester' => 6,
            'subjects' => ['Informatika'],
            'hourly_rate' => 100000,
            'student_card_url' => 'card.jpg',
            'verification_status' => 'APPROVED',
        ]);

        $booking = Booking::create([
            'id' => (string) Str::uuid(),
            'booking_code' => 'TGO-PRESENCE1',
            'student_id' => $student->id,
            'tutor_id' => $tutorProfile->id,
            'district_id' => $district->id,
            'subject_name' => 'Informatika',
            'learning_address' => 'Jl. Tebet No. 1',
            'gmaps_link' => 'https://maps.google.com',
            'scheduled_date' => now()->toDateString(),
            'start_time' => '15:00',
            'end_time' => '17:00',
            'total_hours' => 2,
            'total_amount' => 200000,
            'platform_fee' => 20000,
            'tutor_earnings' => 180000,
            'status' => 'PAID',
        ]);

        // Student checks tutor status (Tutor offline)
        $response = $this->actingAs($student)->get("/chat/{$booking->id}/partner-status");
        $response->assertOk()
            ->assertJson(['is_online' => false, 'last_seen' => 'Offline']);

        // Now tutor becomes online
        Cache::put('user-online-' . $tutorUser->id, true, now()->addMinutes(3));

        $response = $this->actingAs($student)->get("/chat/{$booking->id}/partner-status");
        $response->assertOk()
            ->assertJson(['is_online' => true, 'last_seen' => 'Online']);
    }
}
