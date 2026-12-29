<?php

namespace Tests\Feature;

use App\Models\CoverageDistrict;
use App\Models\TutorProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class TutorCvUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_replaced_cv_is_stored_where_its_link_points(): void
    {
        // Disk default berbeda dari disk publik, seperti di server produksi
        Storage::fake('public');
        Storage::fake('local');
        config(['filesystems.default' => 'local']);

        $user = User::factory()->create(['role' => 'TUTOR', 'status' => 'ACTIVE']);
        $tutor = TutorProfile::create([
            'id' => (string) Str::uuid(),
            'user_id' => $user->id,
            'university' => 'UNS',
            'major' => 'PTIK',
            'semester' => 5,
            'student_card_url' => 'ktm/lama.jpg',
            'cv_url' => 'tutor_cvs/lama.pdf',
            'subjects' => ['Matematika'],
            'hourly_rate' => 50000,
            'verification_status' => 'APPROVED',
        ]);
        $district = CoverageDistrict::create(['city' => 'Surakarta', 'district_name' => 'Jebres', 'province' => 'Jawa Tengah', 'is_active' => true]);

        $this->actingAs($user)->post(action([\App\Http\Controllers\TutorController::class, 'updateSettings']), [
            'subjects' => ['Matematika'],
            'coverage_district_ids' => [$district->id],
            'cv_file' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $path = $tutor->fresh()->cv_url;
        $this->assertNotSame('tutor_cvs/lama.pdf', $path);
        Storage::disk('public')->assertExists($path);
        $this->assertStringEndsWith('/storage/' . $path, $tutor->fresh()->cv_full_url);
    }
}
