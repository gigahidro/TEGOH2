<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RejectAdminFromWebTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_is_automatically_disconnected_from_web_session(): void
    {
        $admin = User::factory()->create([
            'role' => 'ADMIN',
            'email' => 'admin_test@tegoh.id',
        ]);

        // Simulasikan admin memiliki sesi web dan membuka dashboard
        $response = $this->actingAs($admin, 'web')->get('/dashboard');

        // Harus dialihkan ke /login karena sesi admin langsung diputus oleh middleware
        $response->assertRedirect('/login');
        $this->assertGuest('web');
    }

    public function test_admin_cannot_login_via_web_login_form(): void
    {
        $admin = User::factory()->create([
            'role' => 'ADMIN',
            'email' => 'admin_attempt@tegoh.id',
            'password' => bcrypt('password123'),
        ]);

        $response = $this->post('/login', [
            'email' => 'admin_attempt@tegoh.id',
            'password' => 'password123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest('web');
    }

    public function test_student_and_tutor_can_access_normally(): void
    {
        $student = User::factory()->create([
            'role' => 'STUDENT',
            'email' => 'student_test@tegoh.id',
        ]);

        $response = $this->actingAs($student, 'web')->get('/dashboard');
        $response->assertOk();
    }
}
