<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }

    public function test_banned_users_cannot_authenticate(): void
    {
        $user = User::factory()->create([
            'status' => 'BANNED',
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    public function test_tutor_cannot_login_via_student_portal(): void
    {
        $tutor = User::factory()->create([
            'role' => 'TUTOR',
        ]);

        $response = $this->post('/login', [
            'email' => $tutor->email,
            'password' => 'password',
            'role' => 'STUDENT',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors(['email']);
        $this->assertStringContainsString('Tentor, bukan Murid', session('errors')->first('email'));
    }

    public function test_student_cannot_login_via_tutor_portal(): void
    {
        $student = User::factory()->create([
            'role' => 'STUDENT',
        ]);

        $response = $this->post('/login', [
            'email' => $student->email,
            'password' => 'password',
            'role' => 'TUTOR',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors(['email']);
        $this->assertStringContainsString('Murid, bukan Tentor', session('errors')->first('email'));
    }

    public function test_tutor_can_login_via_tutor_portal(): void
    {
        $tutor = User::factory()->create([
            'role' => 'TUTOR',
        ]);

        $response = $this->post('/login', [
            'email' => $tutor->email,
            'password' => 'password',
            'role' => 'TUTOR',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }
}
