<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\FirebaseTokenVerifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FirebaseGoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    private function mockVerifier(array $claims): void
    {
        $this->mock(FirebaseTokenVerifier::class, function ($mock) use ($claims) {
            $mock->shouldReceive('verify', 'verifyGoogleSignIn')->andReturn($claims);
        });
    }

    public function test_admin_can_login_with_verified_google_token(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@tegoh.id',
            'role' => 'ADMIN',
            'status' => 'ACTIVE',
            'google_id' => null,
        ]);

        $this->mockVerifier([
            'uid' => 'firebase-uid-admin-1',
            'email' => 'admin@tegoh.id',
            'name' => 'Admin TEGOH',
            'picture' => 'https://example.com/avatar.png',
        ]);

        $response = $this->postJson('/api/admin/auth/google', [
            'id_token' => 'mock-firebase-id-token',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.email', 'admin@tegoh.id');

        $this->assertNotEmpty($response->json('data.token'));
        $this->assertEquals('firebase-uid-admin-1', $admin->fresh()->google_id);
    }

    public function test_non_admin_is_rejected_from_mobile_admin_google_login(): void
    {
        User::factory()->create([
            'email' => 'student@tegoh.id',
            'role' => 'STUDENT',
            'status' => 'ACTIVE',
        ]);

        $this->mockVerifier([
            'uid' => 'firebase-uid-student-1',
            'email' => 'student@tegoh.id',
            'name' => 'Budi Siswa',
            'picture' => null,
        ]);

        $response = $this->postJson('/api/admin/auth/google', [
            'id_token' => 'mock-firebase-id-token',
        ]);

        $response->assertStatus(403)
            ->assertJsonPath('success', false);
    }

    public function test_new_student_can_register_and_login_via_google_on_web(): void
    {
        $this->mockVerifier([
            'uid' => 'firebase-uid-new-student',
            'email' => 'siswa.baru@gmail.com',
            'name' => 'Siti Siswa',
            'picture' => 'https://example.com/siti.png',
        ]);

        $response = $this->post('/auth/google', [
            'id_token' => 'mock-firebase-id-token',
            'role' => 'STUDENT',
        ]);

        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'siswa.baru@gmail.com',
            'google_id' => 'firebase-uid-new-student',
            'role' => 'STUDENT',
        ]);
    }

    public function test_admin_cannot_login_via_web_google_portal(): void
    {
        User::factory()->create([
            'email' => 'admin@tegoh.id',
            'role' => 'ADMIN',
            'status' => 'ACTIVE',
        ]);

        $this->mockVerifier([
            'uid' => 'firebase-uid-admin-web',
            'email' => 'admin@tegoh.id',
            'name' => 'Admin TEGOH',
            'picture' => null,
        ]);

        $response = $this->post('/auth/google', [
            'id_token' => 'mock-firebase-id-token',
            'role' => 'STUDENT',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    public function test_unregistered_tutor_cannot_auto_register_via_google_without_cv(): void
    {
        $this->mockVerifier([
            'uid' => 'firebase-uid-new-tutor',
            'email' => 'calon.tentor@gmail.com',
            'name' => 'Calon Tentor',
            'picture' => null,
        ]);

        $response = $this->post('/auth/google', [
            'id_token' => 'mock-firebase-id-token',
            'role' => 'TUTOR',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
        $this->assertDatabaseMissing('users', ['email' => 'calon.tentor@gmail.com']);
    }
}
