<?php

namespace Tests\Feature;

use App\Models\LearningModule;
use App\Models\ModuleAttempt;
use App\Models\ModuleUserProgress;
use App\Models\User;
use App\Services\ModuleRppDocxService;
use Database\Seeders\LearningModuleSeeder;
use Database\Seeders\SubjectSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LearningModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SubjectSeeder::class);
        $this->seed(LearningModuleSeeder::class);
    }

    public function test_guest_cannot_access_learning_modules(): void
    {
        $this->get('/modul')->assertRedirect('/login');
        $this->get('/modul/informatika-x-ipo-gerbang-logika')->assertRedirect('/login');
    }

    public function test_student_can_view_modules_index_bank_soal_and_module_redirects_to_learning_lab(): void
    {
        config([
            'services.learning_lab.url' => 'https://lab.tegoh.id',
            'services.learning_lab.sso_secret' => 'test-shared-secret',
        ]);

        $student = User::factory()->create(['role' => 'STUDENT', 'status' => 'ACTIVE']);
        $module = LearningModule::where('slug', 'informatika-x-ipo-gerbang-logika')->firstOrFail();

        $this->actingAs($student)
            ->get('/bank-soal')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Student/BankSoal')
                ->has('learningModules', 1)
                ->where('learningModules.0.slug', $module->slug)
            );

        $indexRes = $this->actingAs($student)->get('/modul');
        $indexRes->assertRedirect();
        $indexLocation = (string) $indexRes->headers->get('Location');
        $this->assertStringStartsWith('https://lab.tegoh.id/sso?token=', $indexLocation);
        $this->assertStringNotContainsString('&next=', $indexLocation);

        $redirectRes = $this->actingAs($student)->get("/modul/{$module->slug}");
        $redirectRes->assertRedirect();

        $location = (string) $redirectRes->headers->get('Location');
        $this->assertStringStartsWith('https://lab.tegoh.id/sso?token=', $location);
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $this->assertSame('/#/informatika-x-ipo-gerbang-logika', $query['next'] ?? null);

        $inertiaVersion = app(\App\Http\Middleware\HandleInertiaRequests::class)->version(request()) ?? '';
        $inertiaRes = $this->actingAs($student)
            ->withHeaders([
                'X-Inertia' => 'true',
                'X-Inertia-Version' => $inertiaVersion,
            ])
            ->get("/modul/{$module->slug}");
        $inertiaRes->assertStatus(409);
        $this->assertStringStartsWith(
            'https://lab.tegoh.id/sso?token=',
            (string) $inertiaRes->headers->get('X-Inertia-Location')
        );

        $this->actingAs($student)
            ->get('/modul/slug-tidak-ada')
            ->assertNotFound();
    }

    public function test_student_can_persist_lab_and_mission_progress(): void
    {
        $student = User::factory()->create(['role' => 'STUDENT', 'status' => 'ACTIVE']);
        $module = LearningModule::where('slug', 'informatika-x-ipo-gerbang-logika')->firstOrFail();

        $this->actingAs($student)
            ->postJson("/modul/{$module->slug}/progress", [
                'explored_gates' => ['AND', 'OR', 'XOR'],
                'completed_missions' => [0, 2],
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $progress = ModuleUserProgress::where('learning_module_id', $module->id)
            ->where('user_id', $student->id)
            ->firstOrFail();

        $this->assertEqualsCanonicalizing(['AND', 'OR', 'XOR'], $progress->explored_gates);
        $this->assertSame([0, 2], $progress->completed_missions);
    }

    public function test_student_summative_quiz_is_graded_on_server_and_updates_progress(): void
    {
        $student = User::factory()->create(['role' => 'STUDENT', 'status' => 'ACTIVE']);
        $module = LearningModule::where('slug', 'informatika-x-ipo-gerbang-logika')->firstOrFail();
        $questions = $module->questions()->where('assessment_type', 'SUMMATIVE')->get();

        $answers = [];
        foreach ($questions as $q) {
            if ($q->question_type === 'MULTIPLE_CHOICE') {
                $answers[$q->id] = $q->accepted_answers[0];
            } else {
                // Uji normalisasi spasi & huruf besar/kecil pada jawaban isian singkat
                $answers[$q->id] = '  ' . strtoupper((string) $q->accepted_answers[0]) . '  ';
            }
        }

        $response = $this->actingAs($student)
            ->postJson("/modul/{$module->slug}/quiz", [
                'assessment_type' => 'SUMMATIVE',
                'answers' => $answers,
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('attempt.mc_correct', 8)
            ->assertJsonPath('attempt.short_correct', 4)
            ->assertJsonPath('attempt.is_passed', true);

        $this->assertEquals(100, (float) $response->json('attempt.percentage'));

        $this->assertDatabaseHas('module_attempts', [
            'learning_module_id' => $module->id,
            'user_id' => $student->id,
            'assessment_type' => 'SUMMATIVE',
            'is_passed' => true,
        ]);

        $this->assertDatabaseHas('module_user_progress', [
            'learning_module_id' => $module->id,
            'user_id' => $student->id,
            'is_passed' => true,
        ]);
    }

    public function test_tutor_can_view_printable_rpp_and_module_redirects_to_learning_lab(): void
    {
        config([
            'services.learning_lab.url' => 'https://lab.tegoh.id',
            'services.learning_lab.sso_secret' => 'test-shared-secret',
        ]);

        $tutor = User::factory()->create(['role' => 'TUTOR', 'status' => 'ACTIVE']);
        $module = LearningModule::where('slug', 'informatika-x-ipo-gerbang-logika')->firstOrFail();

        $redirectRes = $this->actingAs($tutor)->get("/modul/{$module->slug}");
        $redirectRes->assertRedirect();
        $this->assertStringStartsWith(
            'https://lab.tegoh.id/sso?token=',
            (string) $redirectRes->headers->get('Location')
        );

        $this->actingAs($tutor)
            ->get("/modul/{$module->slug}/rpp")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Modules/PrintRpp')
                ->where('module.slug', $module->slug)
            );
    }

    public function test_authenticated_user_can_download_module_as_valid_docx_and_service_generates_ooxml(): void
    {
        $student = User::factory()->create(['role' => 'STUDENT', 'status' => 'ACTIVE']);
        $module = LearningModule::where('slug', 'informatika-x-ipo-gerbang-logika')->firstOrFail();

        $response = $this->actingAs($student)
            ->get("/modul/{$module->slug}/rpp/docx");

        $response->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            (string) $response->headers->get('Content-Type')
        );

        // Pastikan generator dinamis menghasilkan OOXML valid
        $docxPath = app(ModuleRppDocxService::class)->generateTempFile($module);
        $this->assertFileExists($docxPath);

        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($docxPath) === true);
        $docXml = $zip->getFromName('word/document.xml');
        $zip->close();
        @unlink($docxPath);

        $this->assertNotFalse($docXml);
        $this->assertStringContainsString('IDENTITAS MODUL', (string) $docXml);
    }

    public function test_learning_lab_sso_launcher_redirects_authenticated_user_with_signed_token(): void
    {
        $this->get('/learning-lab/launch')->assertRedirect('/login');

        config([
            'services.learning_lab.url' => 'https://lab.tegoh.id',
            'services.learning_lab.sso_secret' => 'test-shared-secret',
        ]);

        $student = User::factory()->create([
            'role' => 'STUDENT',
            'status' => 'ACTIVE',
            'name' => 'Siswa SSO Uji',
        ]);

        $response = $this->actingAs($student)->get('/learning-lab/launch');
        $response->assertRedirect();

        $location = (string) $response->headers->get('Location');
        $this->assertStringStartsWith('https://lab.tegoh.id/sso?token=', $location);

        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $parts = explode('.', (string) ($query['token'] ?? ''));
        $this->assertCount(2, $parts);

        $b64Url = static fn (string $raw): string => rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
        $expectedSig = $b64Url(hash_hmac('sha256', $parts[0], 'test-shared-secret', true));
        $this->assertSame($expectedSig, $parts[1]);

        $pad = str_repeat('=', (4 - strlen($parts[0]) % 4) % 4);
        $decoded = json_decode(base64_decode(strtr($parts[0], '-_', '+/') . $pad), true);
        $this->assertSame((string) $student->id, $decoded['user_id']);
        $this->assertSame('Siswa SSO Uji', $decoded['name']);
        $this->assertSame('STUDENT', $decoded['role']);
    }

    public function test_logout_syncs_learning_lab_session_when_configured(): void
    {
        config([
            'services.learning_lab.url' => 'https://lab.tegoh.id',
            'services.learning_lab.sso_secret' => 'test-shared-secret',
            'services.learning_lab.sync_logout_in_tests' => true,
        ]);

        $student = User::factory()->create([
            'role' => 'STUDENT',
            'status' => 'ACTIVE',
        ]);

        $response = $this->actingAs($student)->post('/logout');

        $this->assertGuest();
        $response->assertRedirectContains('https://lab.tegoh.id/logout?next=');
    }
}
