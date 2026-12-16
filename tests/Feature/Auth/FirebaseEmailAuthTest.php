<?php

namespace Tests\Feature\Auth;

use App\Models\CoverageDistrict;
use App\Models\User;
use App\Services\FirebaseTokenVerifier;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use RuntimeException;
use Tests\TestCase;

class FirebaseEmailAuthTest extends TestCase
{
    use RefreshDatabase;

    private function fakeVerifier(array $claims, ?string $throwsWhenRequiredMessage = null): void
    {
        $fake = new class($claims, $throwsWhenRequiredMessage) extends FirebaseTokenVerifier {
            public function __construct(
                private array $claims,
                private ?string $throwsWhenRequiredMessage,
            ) {}

            public function verify(string $idToken, bool $requireEmailVerified = true): array
            {
                if ($requireEmailVerified && $this->throwsWhenRequiredMessage !== null) {
                    throw new RuntimeException($this->throwsWhenRequiredMessage);
                }

                return $this->claims;
            }
        };

        $this->app->instance(FirebaseTokenVerifier::class, $fake);
    }

    public function test_unverified_registration_redirects_to_verify_email_and_blocks_dashboard(): void
    {
        $district = CoverageDistrict::create([
            'province' => 'Jawa Tengah',
            'city' => 'Surakarta',
            'district_name' => 'Laweyan',
            'is_active' => true,
        ]);

        $this->fakeVerifier([
            'uid' => 'firebase-uid-123',
            'email' => 'murid.baru@example.com',
            'name' => 'Murid Baru',
            'picture' => null,
            'email_verified' => false,
            'provider' => 'password',
        ]);

        $response = $this->post('/register', [
            'role' => 'STUDENT',
            'name' => 'Murid Baru',
            'email' => 'murid.baru@example.com',
            'phone' => '081234567890',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'district_id' => $district->id,
            'address' => 'Jl. Slamet Riyadi No. 10',
            'firebase_id_token' => 'fake-firebase-token',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('verification.notice', absolute: false));

        $user = User::where('email', 'murid.baru@example.com')->first();
        $this->assertNotNull($user);
        $this->assertNull($user->email_verified_at);

        $this->get('/dashboard')->assertRedirect(route('verification.notice', absolute: false));
    }

    public function test_verified_firebase_registration_marks_email_verified_and_enters_dashboard(): void
    {
        $district = CoverageDistrict::create([
            'province' => 'Jawa Tengah',
            'city' => 'Surakarta',
            'district_name' => 'Jebres',
            'is_active' => true,
        ]);

        $this->fakeVerifier([
            'uid' => 'firebase-uid-verified-reg',
            'email' => 'verified.reg@example.com',
            'name' => 'Murid Terverifikasi',
            'picture' => null,
            'email_verified' => true,
            'provider' => 'password',
        ]);

        $response = $this->post('/register', [
            'role' => 'STUDENT',
            'name' => 'Murid Terverifikasi',
            'email' => 'verified.reg@example.com',
            'phone' => '081234567891',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'district_id' => $district->id,
            'address' => 'Jl. Ir. Sutami No. 36A',
            'firebase_id_token' => 'fake-verified-token',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));

        $user = User::where('email', 'verified.reg@example.com')->first();
        $this->assertNotNull($user);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_user_can_complete_email_verification_with_verified_firebase_token(): void
    {
        Event::fake([Verified::class]);

        $user = User::factory()->unverified()->create([
            'email' => 'unverified@example.com',
            'role' => 'STUDENT',
        ]);

        $this->fakeVerifier([
            'uid' => 'firebase-uid-verified',
            'email' => 'unverified@example.com',
            'name' => $user->name,
            'picture' => null,
            'email_verified' => true,
            'provider' => 'password',
        ]);

        $response = $this->actingAs($user)->post(route('verification.firebase'), [
            'id_token' => 'verified-id-token',
        ]);

        $response->assertRedirect(route('dashboard', absolute: false).'?verified=1');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        Event::assertDispatched(Verified::class);
    }

    public function test_firebase_verification_rejects_mismatched_email(): void
    {
        $user = User::factory()->unverified()->create([
            'email' => 'asli@example.com',
            'role' => 'STUDENT',
        ]);

        $this->fakeVerifier([
            'uid' => 'firebase-uid-other',
            'email' => 'oranglain@example.com',
            'name' => 'Orang Lain',
            'picture' => null,
            'email_verified' => true,
            'provider' => 'password',
        ]);

        $response = $this->actingAs($user)->post(route('verification.firebase'), [
            'id_token' => 'other-user-token',
        ]);

        $response->assertSessionHasErrors('firebase');
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_firebase_email_login_syncs_verified_status_and_enters_dashboard(): void
    {
        $user = User::factory()->unverified()->create([
            'email' => 'student@example.com',
            'role' => 'STUDENT',
            'status' => 'ACTIVE',
        ]);

        $this->fakeVerifier([
            'uid' => 'firebase-uid-login',
            'email' => 'student@example.com',
            'name' => $user->name,
            'picture' => null,
            'email_verified' => true,
            'provider' => 'password',
        ]);

        $response = $this->post(route('login.firebase_email'), [
            'id_token' => 'verified-login-token',
            'role' => 'STUDENT',
            'remember' => true,
        ]);

        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_firebase_email_login_redirects_unverified_user_to_verify_email(): void
    {
        $user = User::factory()->unverified()->create([
            'email' => 'pending@example.com',
            'role' => 'STUDENT',
            'status' => 'ACTIVE',
        ]);

        $this->fakeVerifier([
            'uid' => 'firebase-uid-pending',
            'email' => 'pending@example.com',
            'name' => $user->name,
            'picture' => null,
            'email_verified' => false,
            'provider' => 'password',
        ]);

        $response = $this->post(route('login.firebase_email'), [
            'id_token' => 'unverified-login-token',
            'role' => 'STUDENT',
        ]);

        $this->assertAuthenticatedAs($user);
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
        $response->assertRedirect(route('verification.notice', absolute: false));
    }

    public function test_firebase_email_login_enforces_portal_role(): void
    {
        $tutor = User::factory()->create([
            'email' => 'tutor@example.com',
            'role' => 'TUTOR',
            'status' => 'ACTIVE',
        ]);

        $this->fakeVerifier([
            'uid' => 'firebase-uid-tutor',
            'email' => 'tutor@example.com',
            'name' => $tutor->name,
            'picture' => null,
            'email_verified' => true,
            'provider' => 'password',
        ]);

        $response = $this->post(route('login.firebase_email'), [
            'id_token' => 'tutor-token',
            'role' => 'STUDENT',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    public function test_locked_subdomain_enforces_portal_role_for_firebase_email_login(): void
    {
        $tutor = User::factory()->create([
            'email' => 'tutor-locked@example.com',
            'role' => 'TUTOR',
            'status' => 'ACTIVE',
        ]);

        $this->fakeVerifier([
            'uid' => 'firebase-uid-tutor-locked',
            'email' => 'tutor-locked@example.com',
            'name' => $tutor->name,
            'picture' => null,
            'email_verified' => true,
            'provider' => 'password',
        ]);

        $response = $this->withHeaders(['Host' => 'murid.tegoh.id'])
            ->post('https://murid.tegoh.id/auth/firebase-email', [
                'id_token' => 'tutor-token',
                'role' => 'TUTOR',
            ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }
}
