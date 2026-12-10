<?php

namespace Tests\Feature\Api;

use App\Models\Booking;
use App\Models\CoverageDistrict;
use App\Models\Payout;
use App\Models\TutorProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_login_generates_valid_token(): void
    {
        $admin = User::factory()->create([
            'role' => 'ADMIN',
            'email' => 'admin@tegoh.id',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->postJson('/api/admin/auth/login', [
            'email' => 'admin@tegoh.id',
            'password' => 'password123',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'data' => [
                    'token',
                    'user' => ['id', 'name', 'email', 'role'],
                ],
            ]);

        $this->assertTrue($response->json('success'));
        $this->assertNotEmpty($response->json('data.token'));
    }

    public function test_non_admin_login_is_rejected(): void
    {
        $student = User::factory()->create([
            'role' => 'STUDENT',
            'email' => 'student@tegoh.id',
            'password' => Hash::make('password123'),
        ]);

        $response = $this->postJson('/api/admin/auth/login', [
            'email' => 'student@tegoh.id',
            'password' => 'password123',
        ]);

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
            ]);
    }

    public function test_non_admin_token_cannot_access_protected_admin_routes(): void
    {
        $student = User::factory()->create(['role' => 'STUDENT']);

        $response = $this->actingAs($student, 'sanctum')->getJson('/api/admin/dashboard/stats');

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'message' => 'Unauthorized. Admin access required.',
            ]);
    }

    public function test_admin_can_get_profile_and_logout(): void
    {
        $admin = User::factory()->create(['role' => 'ADMIN']);
        $token = $admin->createToken('admin-token')->plainTextToken;

        $meResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/admin/auth/me');

        $meResponse->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $admin->id,
                    'role' => 'ADMIN',
                ],
            ]);

        $logoutResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/admin/auth/logout');

        $logoutResponse->assertOk()
            ->assertJson([
                'success' => true,
            ]);

        $this->assertCount(0, $admin->tokens);
    }

    public function test_fetching_dashboard_stats_returns_valid_structure(): void
    {
        $admin = User::factory()->create(['role' => 'ADMIN']);

        $response = $this->actingAs($admin, 'sanctum')->getJson('/api/admin/dashboard/stats');

        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'data' => [
                    'total_tutors',
                    'pending_tutors',
                    'total_students',
                    'total_bookings',
                    'completed_bookings',
                    'total_revenue',
                    'gross_revenue',
                    'tutor_wallet_balance',
                    'student_wallet_balance',
                    'unfinished_sessions_count',
                    'escrow_held_amount',
                    'pending_payouts_count',
                    'pending_payouts_amount',
                ],
            ]);

        $this->assertTrue($response->json('success'));
    }

    public function test_listing_pending_tutors_and_approving_tutor_works(): void
    {
        $admin = User::factory()->create(['role' => 'ADMIN']);
        $tutorUser = User::factory()->create(['role' => 'TUTOR']);
        $tutorProfile = TutorProfile::create([
            'id' => (string) Str::uuid(),
            'user_id' => $tutorUser->id,
            'university' => 'UGM',
            'major' => 'Matematika',
            'semester' => 6,
            'student_card_url' => 'ktm.jpg',
            'hourly_rate' => 75000,
            'verification_status' => 'PENDING',
        ]);

        // List pending
        $response = $this->actingAs($admin, 'sanctum')->getJson('/api/admin/tutors/pending');
        $response->assertOk();
        $this->assertCount(1, $response->json('data.data'));

        // Approve
        $actionResponse = $this->actingAs($admin, 'sanctum')->postJson("/api/admin/tutors/{$tutorProfile->id}/action", [
            'action' => 'APPROVE',
        ]);

        $actionResponse->assertOk()
            ->assertJson([
                'success' => true,
            ]);

        $tutorProfile->refresh();
        $this->assertEquals('APPROVED', $tutorProfile->verification_status);
    }

    public function test_rejecting_tutor_with_reason_works(): void
    {
        $admin = User::factory()->create(['role' => 'ADMIN']);
        $tutorUser = User::factory()->create(['role' => 'TUTOR']);
        $tutorProfile = TutorProfile::create([
            'id' => (string) Str::uuid(),
            'user_id' => $tutorUser->id,
            'university' => 'UGM',
            'major' => 'Biologi',
            'semester' => 4,
            'student_card_url' => 'ktm.jpg',
            'hourly_rate' => 70000,
            'verification_status' => 'PENDING',
        ]);

        $actionResponse = $this->actingAs($admin, 'sanctum')->postJson("/api/admin/tutors/{$tutorProfile->id}/action", [
            'action' => 'REJECT',
            'rejection_note' => 'KTM tidak terbaca.',
        ]);

        $actionResponse->assertOk()
            ->assertJson([
                'success' => true,
            ]);

        $tutorProfile->refresh();
        $this->assertEquals('REJECTED', $tutorProfile->verification_status);
        $this->assertEquals('KTM tidak terbaca.', $tutorProfile->verification_note);
    }

    public function test_listing_payouts_and_approving_payout_works(): void
    {
        $admin = User::factory()->create(['role' => 'ADMIN']);
        $tutorUser = User::factory()->create(['role' => 'TUTOR']);
        $tutorProfile = TutorProfile::create([
            'id' => (string) Str::uuid(),
            'user_id' => $tutorUser->id,
            'university' => 'ITB',
            'major' => 'Informatika',
            'semester' => 8,
            'student_card_url' => 'ktm.jpg',
            'hourly_rate' => 100000,
            'verification_status' => 'APPROVED',
            'wallet_balance' => 500000,
        ]);

        $payout = Payout::create([
            'id' => (string) Str::uuid(),
            'tutor_id' => $tutorProfile->id,
            'amount' => 200000,
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_name' => 'Tutor ITB',
            'status' => 'PENDING',
        ]);

        // List payouts
        $response = $this->actingAs($admin, 'sanctum')->getJson('/api/admin/payouts');
        $response->assertOk();
        $this->assertCount(1, $response->json('data.data'));

        // Approve payout with proof file and reference number
        $file = \Illuminate\Http\UploadedFile::fake()->image('struk_payout.jpg', 600, 800);
        $actionResponse = $this->actingAs($admin, 'sanctum')->postJson("/api/admin/payouts/{$payout->id}/action", [
            'action' => 'APPROVE',
            'reference_number' => 'TRF-BCA-20261114',
            'proof_file' => $file,
        ]);

        $actionResponse->assertOk()
            ->assertJson([
                'success' => true,
            ]);

        $payout->refresh();
        $tutorProfile->refresh();

        $this->assertEquals('COMPLETED', $payout->status);
        $this->assertEquals('TRF-BCA-20261114', $payout->reference_number);
        $this->assertNotNull($payout->proof_url);
        $this->assertNotNull($payout->proof_full_url);
        $this->assertEquals(300000.00, (float) $tutorProfile->wallet_balance);
    }

    public function test_rejecting_payout_works(): void
    {
        $admin = User::factory()->create(['role' => 'ADMIN']);
        $tutorUser = User::factory()->create(['role' => 'TUTOR']);
        $tutorProfile = TutorProfile::create([
            'id' => (string) Str::uuid(),
            'user_id' => $tutorUser->id,
            'university' => 'ITB',
            'major' => 'Informatika',
            'semester' => 8,
            'student_card_url' => 'ktm.jpg',
            'hourly_rate' => 100000,
            'verification_status' => 'APPROVED',
            'wallet_balance' => 500000,
        ]);

        $payout = Payout::create([
            'id' => (string) Str::uuid(),
            'tutor_id' => $tutorProfile->id,
            'amount' => 200000,
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_name' => 'Tutor ITB',
            'status' => 'PENDING',
        ]);

        $actionResponse = $this->actingAs($admin, 'sanctum')->postJson("/api/admin/payouts/{$payout->id}/action", [
            'action' => 'REJECT',
            'rejection_note' => 'Nama rekening tidak sesuai.',
        ]);

        $actionResponse->assertOk()
            ->assertJson([
                'success' => true,
            ]);

        $payout->refresh();
        $tutorProfile->refresh();

        $this->assertEquals('REJECTED', $payout->status);
        $this->assertEquals('Nama rekening tidak sesuai.', $payout->rejection_note);
        $this->assertEquals(500000.00, (float) $tutorProfile->wallet_balance);
    }

    public function test_booking_listing_and_detail_works(): void
    {
        $admin = User::factory()->create(['role' => 'ADMIN']);
        $district = CoverageDistrict::create([
            'province' => 'Jawa Tengah',
            'city' => 'Surakarta',
            'district_name' => 'Banjarsari',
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
            'university' => 'UNS',
            'major' => 'Pendidikan Matematika',
            'semester' => 6,
            'hourly_rate' => 60000,
            'student_card_url' => 'ktm.jpg',
            'verification_status' => 'APPROVED',
        ]);

        $booking = Booking::create([
            'id' => (string) Str::uuid(),
            'booking_code' => 'TGH-TEST01',
            'student_id' => $student->id,
            'tutor_id' => $tutorProfile->id,
            'district_id' => $district->id,
            'subject_name' => 'Matematika SMP',
            'learning_address' => 'Jl. Slamet Riyadi',
            'gmaps_link' => 'https://maps.google.com/?q=solo',
            'scheduled_date' => now()->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '12:00:00',
            'total_hours' => 2,
            'total_amount' => 125000,
            'platform_fee' => 5000,
            'tutor_earnings' => 120000,
            'status' => 'PAID',
        ]);

        // Test index
        $indexResponse = $this->actingAs($admin, 'sanctum')->getJson('/api/admin/bookings');
        $indexResponse->assertOk();
        $this->assertCount(1, $indexResponse->json('data.data'));

        // Test show
        $showResponse = $this->actingAs($admin, 'sanctum')->getJson("/api/admin/bookings/{$booking->id}");
        $showResponse->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $booking->id,
                    'booking_code' => 'TGH-TEST01',
                ],
            ]);
    }

    public function test_admin_can_fetch_recent_notifications_with_unread_count(): void
    {
        $admin = User::factory()->create(['role' => 'ADMIN']);
        $student = User::factory()->create(['role' => 'STUDENT']);

        // Insert dummy notifications
        for ($i = 1; $i <= 25; $i++) {
            \Illuminate\Support\Facades\DB::table('notifications')->insert([
                'id' => (string) Str::uuid(),
                'type' => 'App\Notifications\BookingStatusChanged',
                'notifiable_type' => User::class,
                'notifiable_id' => $student->id,
                'data' => json_encode([
                    'title' => "Notifikasi #{$i}",
                    'message' => "Pesan notifikasi {$i}",
                    'order' => $i,
                ]),
                'read_at' => $i <= 5 ? now() : null, // 20 unread, 5 read
                'created_at' => now()->addMinutes($i),
                'updated_at' => now()->addMinutes($i),
            ]);
        }

        $response = $this->actingAs($admin, 'sanctum')->getJson('/api/admin/notifications');

        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'data' => [
                    'notifications',
                    'unread_count',
                ],
            ]);

        $this->assertTrue($response->json('success'));
        $this->assertCount(20, $response->json('data.notifications'));
        $this->assertEquals(20, $response->json('data.unread_count'));
        // Verify most recent is first
        $this->assertEquals(25, $response->json('data.notifications.0.data.order'));
    }
}
