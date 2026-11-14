<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\CoverageDistrict;
use App\Models\Subject;
use App\Models\TutorProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminSubjectAndDistrictApiTest extends TestCase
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
            'name' => 'Super Admin',
            'email' => 'admin@tegoh.id',
        ]);

        $this->student = User::factory()->create([
            'role' => 'STUDENT',
            'name' => 'Siswa Belajar',
            'email' => 'siswa@tegoh.id',
        ]);

        $this->tutor = User::factory()->create([
            'role' => 'TUTOR',
            'name' => 'Tentor Hebat',
            'email' => 'tentor@tegoh.id',
        ]);
    }

    // ==========================================
    // 1. SECURITY & NON-ADMIN ACCESS CONTROL
    // ==========================================

    public function test_unauthenticated_request_is_rejected(): void
    {
        $this->getJson('/api/admin/subjects')->assertStatus(401);
        $this->getJson('/api/admin/districts')->assertStatus(401);
    }

    public function test_student_cannot_access_admin_subjects_or_districts(): void
    {
        Sanctum::actingAs($this->student);

        $this->getJson('/api/admin/subjects')
            ->assertStatus(403)
            ->assertJson([
                'success' => false,
                'message' => 'Unauthorized. Admin access required.',
            ]);

        $this->getJson('/api/admin/districts')
            ->assertStatus(403)
            ->assertJson([
                'success' => false,
                'message' => 'Unauthorized. Admin access required.',
            ]);
    }

    public function test_tutor_cannot_access_admin_subjects_or_districts(): void
    {
        Sanctum::actingAs($this->tutor);

        $this->getJson('/api/admin/subjects')
            ->assertStatus(403);

        $this->getJson('/api/admin/districts')
            ->assertStatus(403);
    }

    // ==========================================
    // 2. ADMIN SUBJECTS CRUD & SEARCH
    // ==========================================

    public function test_admin_can_list_subjects_with_stats_and_filter(): void
    {
        Sanctum::actingAs($this->admin);

        $response = $this->getJson('/api/admin/subjects');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'stats' => ['total', 'active', 'inactive'],
            'data',
        ]);
        $this->assertTrue($response->json('success'));
        $this->assertGreaterThan(0, $response->json('stats.total'));
    }

    public function test_admin_can_filter_subjects_by_search_and_status(): void
    {
        Sanctum::actingAs($this->admin);

        Subject::create([
            'name' => 'Robotika AI Spesial',
            'slug' => 'robotika-ai-spesial',
            'category' => 'UMUM',
            'is_active' => false,
        ]);

        // Cari dengan kata kunci Robotika
        $searchResponse = $this->getJson('/api/admin/subjects?search=Robotika');
        $searchResponse->assertStatus(200);
        $this->assertCount(1, $searchResponse->json('data.data'));
        $this->assertEquals('Robotika AI Spesial', $searchResponse->json('data.data.0.name'));

        // Filter status inactive
        $inactiveResponse = $this->getJson('/api/admin/subjects?status=INACTIVE');
        $inactiveResponse->assertStatus(200);
        $this->assertTrue(collect($inactiveResponse->json('data.data'))->contains('slug', 'robotika-ai-spesial'));
    }

    public function test_admin_can_create_new_subject_with_auto_slug(): void
    {
        Sanctum::actingAs($this->admin);

        $payload = [
            'name' => 'Pemrograman Web Modern',
            'category' => 'UMUM',
            'is_active' => true,
        ];

        $response = $this->postJson('/api/admin/subjects', $payload);

        $response->assertStatus(201);
        $response->assertJson([
            'success' => true,
            'message' => 'Mata pelajaran berhasil ditambahkan.',
            'data' => [
                'name' => 'Pemrograman Web Modern',
                'slug' => 'pemrograman-web-modern',
                'category' => 'UMUM',
                'is_active' => true,
            ],
        ]);

        $this->assertDatabaseHas('subjects', [
            'name' => 'Pemrograman Web Modern',
            'slug' => 'pemrograman-web-modern',
        ]);
    }

    public function test_admin_can_view_subject_detail(): void
    {
        Sanctum::actingAs($this->admin);

        $subject = Subject::first();

        $response = $this->getJson("/api/admin/subjects/{$subject->id}");

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'data' => [
                'id' => $subject->id,
                'name' => $subject->name,
                'slug' => $subject->slug,
            ],
        ]);
    }

    public function test_admin_can_update_subject(): void
    {
        Sanctum::actingAs($this->admin);

        $subject = Subject::create([
            'name' => 'Bahasa Jerman',
            'slug' => 'bahasa-jerman',
            'category' => 'SMA',
            'is_active' => true,
        ]);

        $response = $this->putJson("/api/admin/subjects/{$subject->id}", [
            'name' => 'Bahasa Jerman Lanjutan',
            'category' => 'UMUM',
            'is_active' => false,
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'data' => [
                'name' => 'Bahasa Jerman Lanjutan',
                'category' => 'UMUM',
                'is_active' => false,
            ],
        ]);

        $this->assertDatabaseHas('subjects', [
            'id' => $subject->id,
            'name' => 'Bahasa Jerman Lanjutan',
            'is_active' => false,
        ]);
    }

    public function test_admin_can_delete_unused_subject(): void
    {
        Sanctum::actingAs($this->admin);

        $subject = Subject::create([
            'name' => 'Astronomi Kuno',
            'slug' => 'astronomi-kuno',
            'category' => 'UMUM',
            'is_active' => true,
        ]);

        $response = $this->deleteJson("/api/admin/subjects/{$subject->id}");

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'action' => 'deleted',
        ]);

        $this->assertDatabaseMissing('subjects', [
            'id' => $subject->id,
        ]);
    }

    public function test_deleting_subject_used_in_bookings_safely_deactivates_it(): void
    {
        Sanctum::actingAs($this->admin);

        $district = CoverageDistrict::firstOrCreate(
            ['city' => 'Surakarta', 'district_name' => 'Jebres'],
            ['province' => 'Jawa Tengah', 'is_active' => true]
        );

        $tutorProfile = TutorProfile::create([
            'user_id' => $this->tutor->id,
            'university' => 'UNS',
            'major' => 'Pendidikan Matematika',
            'semester' => 7,
            'student_card_url' => 'cards/tutor.jpg',
            'hourly_rate' => 60000,
            'verification_status' => 'APPROVED',
            'subjects' => ['Matematika SMA'],
        ]);

        $subject = Subject::where('name', 'Matematika SMA')->first();
        if (!$subject) {
            $subject = Subject::create([
                'name' => 'Matematika SMA',
                'slug' => 'matematika-sma',
                'category' => 'SMA',
                'is_active' => true,
            ]);
        }

        // Simulasikan booking yang merujuk pada subject_name
        Booking::create([
            'id' => (string) Str::uuid(),
            'booking_code' => 'TB-' . strtoupper(Str::random(8)),
            'student_id' => $this->student->id,
            'tutor_id' => $tutorProfile->id,
            'district_id' => $district->id,
            'subject_name' => $subject->name,
            'learning_address' => 'Jl. Jebres No. 10',
            'gmaps_link' => 'https://maps.google.com',
            'scheduled_date' => now()->addDays(2)->toDateString(),
            'start_time' => '15:00:00',
            'end_time' => '17:00:00',
            'total_hours' => 2,
            'total_amount' => 120000,
            'platform_fee' => 10000,
            'tutor_earnings' => 110000,
            'status' => 'PAID',
        ]);

        // Coba hapus mata pelajaran yang memiliki relasi booking
        $response = $this->deleteJson("/api/admin/subjects/{$subject->id}");

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'action' => 'deactivated',
        ]);

        // Record tetap ada di database namun is_active = false
        $this->assertDatabaseHas('subjects', [
            'id' => $subject->id,
            'is_active' => false,
        ]);
    }

    // ==========================================
    // 3. ADMIN DISTRICTS CRUD & VALIDATION
    // ==========================================

    public function test_admin_can_list_districts_with_stats_and_search(): void
    {
        Sanctum::actingAs($this->admin);

        CoverageDistrict::create([
            'province' => 'Jawa Timur',
            'city' => 'Surabaya',
            'district_name' => 'Wonokromo',
            'is_active' => true,
        ]);

        $response = $this->getJson('/api/admin/districts?search=Wonokromo');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'stats' => ['total', 'active', 'inactive', 'cities_count', 'cities_list'],
            'data',
        ]);
        $this->assertTrue(collect($response->json('data.data'))->contains('district_name', 'Wonokromo'));
    }

    public function test_admin_can_create_district_with_default_province(): void
    {
        Sanctum::actingAs($this->admin);

        $payload = [
            'city' => 'Malang',
            'district_name' => 'Klojen',
        ];

        $response = $this->postJson('/api/admin/districts', $payload);

        $response->assertStatus(201);
        $response->assertJson([
            'success' => true,
            'message' => 'Zona wilayah berhasil ditambahkan.',
            'data' => [
                'city' => 'Malang',
                'district_name' => 'Klojen',
                'province' => 'Jawa Timur', // Default province
                'is_active' => true,
            ],
        ]);

        $this->assertDatabaseHas('coverage_districts', [
            'city' => 'Malang',
            'district_name' => 'Klojen',
            'province' => 'Jawa Timur',
            'is_active' => true,
        ]);
    }

    public function test_admin_cannot_create_duplicate_district_in_same_city(): void
    {
        Sanctum::actingAs($this->admin);

        CoverageDistrict::create([
            'province' => 'Jawa Timur',
            'city' => 'Sidoarjo',
            'district_name' => 'Waru',
            'is_active' => true,
        ]);

        $response = $this->postJson('/api/admin/districts', [
            'city' => 'Sidoarjo',
            'district_name' => 'Waru',
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
            'message' => 'Kecamatan di kota tersebut sudah terdaftar.',
        ]);
    }

    public function test_admin_can_view_district_detail(): void
    {
        Sanctum::actingAs($this->admin);

        $district = CoverageDistrict::create([
            'province' => 'Jawa Timur',
            'city' => 'Batu',
            'district_name' => 'Bumiaji',
            'is_active' => true,
        ]);

        $response = $this->getJson("/api/admin/districts/{$district->id}");

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'data' => [
                'id' => $district->id,
                'district_name' => 'Bumiaji',
                'city' => 'Batu',
            ],
        ]);
    }

    public function test_admin_can_update_district(): void
    {
        Sanctum::actingAs($this->admin);

        $district = CoverageDistrict::create([
            'province' => 'Jawa Timur',
            'city' => 'Madiun',
            'district_name' => 'Kartoharjo',
            'is_active' => true,
        ]);

        $response = $this->putJson("/api/admin/districts/{$district->id}", [
            'district_name' => 'Kartoharjo Updated',
            'is_active' => false,
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'data' => [
                'district_name' => 'Kartoharjo Updated',
                'is_active' => false,
            ],
        ]);

        $this->assertDatabaseHas('coverage_districts', [
            'id' => $district->id,
            'district_name' => 'Kartoharjo Updated',
            'is_active' => false,
        ]);
    }

    public function test_admin_can_delete_unused_district(): void
    {
        Sanctum::actingAs($this->admin);

        $district = CoverageDistrict::create([
            'province' => 'Jawa Timur',
            'city' => 'Kediri',
            'district_name' => 'Mojoroto',
            'is_active' => true,
        ]);

        $response = $this->deleteJson("/api/admin/districts/{$district->id}");

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'action' => 'deleted',
        ]);

        $this->assertDatabaseMissing('coverage_districts', [
            'id' => $district->id,
        ]);
    }

    public function test_deleting_district_used_by_user_safely_deactivates_it(): void
    {
        Sanctum::actingAs($this->admin);

        $district = CoverageDistrict::create([
            'province' => 'Jawa Timur',
            'city' => 'Gresik',
            'district_name' => 'Kebomas',
            'is_active' => true,
        ]);

        // Hubungkan siswa ke district ini
        $this->student->update(['district_id' => $district->id]);

        $response = $this->deleteJson("/api/admin/districts/{$district->id}");

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'action' => 'deactivated',
        ]);

        $this->assertDatabaseHas('coverage_districts', [
            'id' => $district->id,
            'is_active' => false,
        ]);
    }

    // ==========================================
    // 4. SUBJECT MODEL HELPER TESTS
    // ==========================================

    public function test_subject_get_active_subject_names_returns_active_or_fallback(): void
    {
        $activeNames = Subject::getActiveSubjectNames();
        $this->assertIsArray($activeNames);
        $this->assertNotEmpty($activeNames);
        $this->assertContains('Matematika SMA', $activeNames);

        // Jika semua subject dinonaktifkan
        Subject::query()->update(['is_active' => false]);
        $fallbackNames = Subject::getActiveSubjectNames();
        $this->assertNotEmpty($fallbackNames);
        $this->assertEquals(Subject::DEFAULT_SUBJECTS, $fallbackNames);
    }
}
