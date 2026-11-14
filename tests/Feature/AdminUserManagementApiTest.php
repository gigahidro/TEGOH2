<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminUserManagementApiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $student;
    private User $tutor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'ADMIN',
            'name' => 'Admin Utama',
            'email' => 'admin@tegoh.id',
        ]);

        $this->student = User::factory()->create([
            'role' => 'STUDENT',
            'name' => 'Siswa Budi',
            'email' => 'budi@tegoh.id',
            'phone' => '081234567890',
        ]);

        $this->tutor = User::factory()->create([
            'role' => 'TUTOR',
            'name' => 'Tentor Siti',
            'email' => 'siti@tegoh.id',
            'phone' => '089876543210',
        ]);
    }

    public function test_admin_can_fetch_users_list_with_stats_and_filter(): void
    {
        Sanctum::actingAs($this->admin);

        $response = $this->getJson('/api/admin/users');

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);
        $response->assertJsonPath('stats.total', 3);
        $response->assertJsonPath('stats.students', 1);
        $response->assertJsonPath('stats.tutors', 1);
        $response->assertJsonPath('stats.admins', 1);

        // Filter role STUDENT
        $filterResponse = $this->getJson('/api/admin/users?role=STUDENT');
        $filterResponse->assertStatus(200);
        $filterResponse->assertJsonPath('data.total', 1);
        $filterResponse->assertJsonPath('data.data.0.email', 'budi@tegoh.id');
    }

    public function test_admin_can_create_new_user(): void
    {
        Sanctum::actingAs($this->admin);

        $payload = [
            'name' => 'Ahmad Baru',
            'email' => 'ahmad@tegoh.id',
            'phone' => '085512345678',
            'role' => 'STUDENT',
            'password' => 'secret123',
            'school_name' => 'SMA 1 Semarang',
            'grade' => 'Kelas 12',
        ];

        $response = $this->postJson('/api/admin/users', $payload);

        $response->assertStatus(201);
        $response->assertJson([
            'success' => true,
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'ahmad@tegoh.id',
            'role' => 'STUDENT',
            'school_name' => 'SMA 1 Semarang',
        ]);
    }

    public function test_admin_can_update_user(): void
    {
        Sanctum::actingAs($this->admin);

        $payload = [
            'name' => 'Siswa Budi Diperbarui',
            'email' => 'budi_update@tegoh.id',
            'phone' => '081234567899',
            'role' => 'STUDENT',
            'status' => 'ACTIVE',
        ];

        $response = $this->putJson("/api/admin/users/{$this->student->id}", $payload);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
        ]);

        $this->assertDatabaseHas('users', [
            'id' => $this->student->id,
            'name' => 'Siswa Budi Diperbarui',
            'email' => 'budi_update@tegoh.id',
        ]);
    }

    public function test_admin_can_delete_user(): void
    {
        Sanctum::actingAs($this->admin);

        $response = $this->deleteJson("/api/admin/users/{$this->student->id}");

        $response->assertStatus(200);
        $this->assertDatabaseMissing('users', [
            'id' => $this->student->id,
        ]);
    }

    public function test_admin_cannot_delete_self(): void
    {
        Sanctum::actingAs($this->admin);

        $response = $this->deleteJson("/api/admin/users/{$this->admin->id}");

        $response->assertStatus(403);
        $this->assertDatabaseHas('users', [
            'id' => $this->admin->id,
        ]);
    }
}
