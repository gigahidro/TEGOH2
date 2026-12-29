<?php

namespace Tests\Feature;

use App\Models\CoverageDistrict;
use App\Models\TutorProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TutorCvUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
    }

    private function tutor(array $attributes = []): TutorProfile
    {
        $user = User::factory()->create(['role' => 'TUTOR', 'status' => 'ACTIVE']);

        // Tanpa student_card_url, sama seperti pendaftaran tentor
        return TutorProfile::create($attributes + [
            'id' => (string) Str::uuid(),
            'user_id' => $user->id,
            'university' => 'UNS',
            'major' => 'PTIK',
            'semester' => 5,
            'student_card_url' => null,
            'cv_url' => 'tutor_cvs/lama.pdf',
            'subjects' => ['Matematika'],
            'hourly_rate' => 50000,
            'verification_status' => 'PENDING',
        ]);
    }

    public function test_replaced_cv_is_private_and_opens_through_its_link(): void
    {
        config(['filesystems.default' => 'public']);
        $tutor = $this->tutor();
        $district = CoverageDistrict::create(['city' => 'Surakarta', 'district_name' => 'Jebres', 'province' => 'Jawa Tengah', 'is_active' => true]);

        $this->actingAs($tutor->user)->post(route('tutor.settings.update'), [
            'subjects' => ['Matematika'],
            'coverage_district_ids' => [$district->id],
            'cv_file' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $tutor->refresh();
        $this->assertNotSame('tutor_cvs/lama.pdf', $tutor->cv_url);
        Storage::disk('local')->assertExists($tutor->cv_url);
        Storage::disk('public')->assertMissing($tutor->cv_url);

        $this->get($tutor->cv_full_url)->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_cv_link_must_be_signed_and_unexpired(): void
    {
        $tutor = $this->tutor();
        Storage::disk('local')->put('tutor_cvs/lama.pdf', '%PDF-1.4');
        $link = $tutor->cv_full_url;

        $this->get(route('tutor.cv', $tutor))->assertForbidden();
        $this->get($link . 'x')->assertForbidden();
        $this->get($link)->assertOk();

        $this->travel(61)->minutes();
        $this->get($link)->assertForbidden();
    }

    public function test_cv_link_survives_portal_redirect(): void
    {
        $tutor = $this->tutor();
        Storage::disk('local')->put('tutor_cvs/lama.pdf', '%PDF-1.4');
        $query = parse_url($tutor->cv_full_url, PHP_URL_PATH) . '?' . parse_url($tutor->cv_full_url, PHP_URL_QUERY);

        $response = $this->get('https://tegoh.id' . $query);
        if ($response->isRedirect()) {
            $this->assertSame('https://murid.tegoh.id' . $query, $response->headers->get('Location'));
        }

        foreach (['murid', 'tentor'] as $portal) {
            $this->get("https://{$portal}.tegoh.id" . $query)->assertOk();
        }
    }

    public function test_old_public_cv_still_opens_and_missing_cv_returns_404(): void
    {
        $tutor = $this->tutor();
        $this->get($tutor->cv_full_url)->assertNotFound();

        Storage::disk('public')->put('tutor_cvs/lama.pdf', '%PDF-1.4');
        $this->get($tutor->cv_full_url)->assertOk();
    }

    public function test_only_admin_list_and_owner_settings_receive_the_cv_link(): void
    {
        $tutor = $this->tutor();
        $this->assertStringNotContainsString('cv', implode(',', array_keys($tutor->fresh()->toArray())));

        $admin = User::factory()->create(['role' => 'ADMIN', 'status' => 'ACTIVE']);
        Sanctum::actingAs($admin, ['*']);
        $item = $this->getJson('/api/admin/tutors/pending')->assertOk()->json('data.data.0');
        $this->assertStringContainsString('signature=', $item['cv_url']);
        $this->assertStringContainsString('signature=', $item['cv_full_url']);

        $this->actingAs($tutor->user)->get(route('tutor.settings'))
            ->assertInertia(fn ($page) => $page->where('profile.cv_full_url', fn ($url) => str_contains($url, 'signature=')));
    }
}
