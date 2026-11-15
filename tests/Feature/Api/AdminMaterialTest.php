<?php

namespace Tests\Feature\Api;

use App\Models\Material;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminMaterialTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create([
            'role' => 'ADMIN',
            'email' => 'admin@tegoh.id',
        ]);
    }

    private function createStudent(): User
    {
        return User::factory()->create([
            'role' => 'STUDENT',
            'email' => 'student@tegoh.id',
        ]);
    }

    public function test_web_admin_path_returns_404(): void
    {
        $response = $this->get('/admin');
        $response->assertNotFound();

        $responseLogin = $this->get('/admin/login');
        $responseLogin->assertNotFound();
    }

    public function test_unauthorized_user_cannot_access_admin_materials(): void
    {
        $response = $this->getJson('/api/admin/materials');
        $response->assertUnauthorized();

        $student = $this->createStudent();
        Sanctum::actingAs($student);

        $responseStudent = $this->getJson('/api/admin/materials');
        $responseStudent->assertForbidden();
    }

    public function test_admin_can_list_materials(): void
    {
        $admin = $this->createAdmin();
        Sanctum::actingAs($admin);

        Material::create([
            'uploaded_by' => $admin->id,
            'subject_name' => 'Matematika SMA',
            'title' => 'Kumpulan Soal Kalkulus 2026',
            'category' => 'BANK_SOAL',
            'education_level' => 'SMA',
            'description' => 'Latihan soal turunan dan integral',
            'storage_key' => 'materials/sample.pdf',
            'file_type' => 'PDF',
            'file_size_kb' => 1024,
            'download_count' => 5,
        ]);

        $response = $this->getJson('/api/admin/materials');

        $response->assertOk()
            ->assertJsonStructure([
                'success',
                'data' => [
                    'data' => [
                        '*' => [
                            'id',
                            'title',
                            'subject_name',
                            'category',
                            'file_type',
                            'file_size_kb',
                            'file_url',
                        ],
                    ],
                ],
            ]);

        $this->assertEquals(1, count($response->json('data.data')));
        $this->assertEquals('Kumpulan Soal Kalkulus 2026', $response->json('data.data.0.title'));
    }

    public function test_admin_can_upload_material_file(): void
    {
        Storage::fake(config('filesystems.default'));

        $admin = $this->createAdmin();
        Sanctum::actingAs($admin);

        $fakeFile = UploadedFile::fake()->create('modul-fisika.pdf', 500, 'application/pdf');

        $payload = [
            'title' => 'Modul Termodinamika SMA',
            'subject_name' => 'Fisika SMA',
            'category' => 'MATERI',
            'education_level' => 'SMA',
            'description' => 'Rangkuman materi termodinamika lengkap.',
            'file' => $fakeFile,
        ];

        $response = $this->postJson('/api/admin/materials', $payload);

        $response->assertCreated()
            ->assertJson([
                'success' => true,
                'message' => 'Materi/Bank Soal berhasil diunggah.',
            ]);

        $this->assertDatabaseHas('materials', [
            'title' => 'Modul Termodinamika SMA',
            'subject_name' => 'Fisika SMA',
            'category' => 'MATERI',
            'file_type' => 'PDF',
        ]);

        $material = Material::where('title', 'Modul Termodinamika SMA')->first();
        $this->assertNotNull($material);
        Storage::disk(config('filesystems.default'))->assertExists($material->storage_key);
    }

    public function test_admin_can_delete_material(): void
    {
        $disk = config('filesystems.default');
        Storage::fake($disk);

        $admin = $this->createAdmin();
        Sanctum::actingAs($admin);

        $storageKey = 'materials/test-delete.pdf';
        Storage::disk($disk)->put($storageKey, 'dummy content');

        $material = Material::create([
            'uploaded_by' => $admin->id,
            'subject_name' => 'Kimia SMA',
            'title' => 'Materi Stoikiometri',
            'category' => 'MATERI',
            'education_level' => 'SMA',
            'description' => 'Materi kimia dasar',
            'storage_key' => $storageKey,
            'file_type' => 'PDF',
            'file_size_kb' => 200,
            'download_count' => 0,
        ]);

        Storage::disk($disk)->assertExists($storageKey);

        $response = $this->deleteJson('/api/admin/materials/' . $material->id);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Materi/Bank Soal berhasil dihapus.',
            ]);

        $this->assertDatabaseMissing('materials', [
            'id' => $material->id,
        ]);

        Storage::disk($disk)->assertMissing($storageKey);
    }

    public function test_admin_can_create_material_via_google_drive_link(): void
    {
        $admin = $this->createAdmin();
        Sanctum::actingAs($admin);

        $gdriveUrl = 'https://drive.google.com/file/d/1BxiMVs0XRA5nFMdKvBdBZjgmUUqptlbs74OgvE2upms/view?usp=sharing';

        $payload = [
            'title' => 'Bank Soal TPS UTBK SNBT 2026',
            'subject_name' => 'Persiapan UTBK/SNBT',
            'category' => 'BANK_SOAL',
            'education_level' => 'UMUM',
            'description' => 'Akses bank soal via Google Drive publik TEGOH.',
            'external_url' => $gdriveUrl,
        ];

        $response = $this->postJson('/api/admin/materials', $payload);

        $response->assertCreated()
            ->assertJson([
                'success' => true,
                'message' => 'Materi/Bank Soal berhasil diunggah.',
                'data' => [
                    'title' => 'Bank Soal TPS UTBK SNBT 2026',
                    'file_type' => 'GDRIVE',
                    'file_size_kb' => 0,
                    'file_url' => $gdriveUrl,
                ],
            ]);

        $this->assertDatabaseHas('materials', [
            'title' => 'Bank Soal TPS UTBK SNBT 2026',
            'external_url' => $gdriveUrl,
            'storage_key' => null,
            'file_type' => 'GDRIVE',
            'file_size_kb' => 0,
        ]);
    }

    public function test_admin_cannot_create_material_without_file_and_external_url(): void
    {
        $admin = $this->createAdmin();
        Sanctum::actingAs($admin);

        $payload = [
            'title' => 'Materi Kosong',
            'subject_name' => 'Fisika SMA',
            'category' => 'MATERI',
            'education_level' => 'SMA',
        ];

        $response = $this->postJson('/api/admin/materials', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['file', 'external_url']);
    }

    public function test_admin_can_delete_material_with_external_url(): void
    {
        $admin = $this->createAdmin();
        Sanctum::actingAs($admin);

        $material = Material::create([
            'uploaded_by' => $admin->id,
            'subject_name' => 'Biologi SMA',
            'title' => 'Ringkasan Biologi Sel',
            'category' => 'MATERI',
            'education_level' => 'SMA',
            'description' => 'Link gdrive ringkasan',
            'external_url' => 'https://drive.google.com/file/d/sample-biologi',
            'storage_key' => null,
            'file_type' => 'GDRIVE',
            'file_size_kb' => 0,
            'download_count' => 0,
        ]);

        $response = $this->deleteJson('/api/admin/materials/' . $material->id);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Materi/Bank Soal berhasil dihapus.',
            ]);

        $this->assertDatabaseMissing('materials', [
            'id' => $material->id,
        ]);
    }

    public function test_student_download_redirects_for_external_url_material(): void
    {
        $admin = $this->createAdmin();
        $student = $this->createStudent();
        $gdriveUrl = 'https://drive.google.com/file/d/student-view-link';

        $material = Material::create([
            'uploaded_by' => $admin->id,
            'subject_name' => 'Matematika SMA',
            'title' => 'Paket Soal Geometri 2026',
            'category' => 'BANK_SOAL',
            'education_level' => 'SMA',
            'description' => 'Link GDrive soal geometri',
            'external_url' => $gdriveUrl,
            'storage_key' => null,
            'file_type' => 'GDRIVE',
            'file_size_kb' => 0,
            'download_count' => 0,
        ]);

        $response = $this->actingAs($student)->get('/bank-soal/' . $material->id . '/download');

        $response->assertRedirect($gdriveUrl);

        $this->assertEquals(1, $material->fresh()->download_count);
    }
}
