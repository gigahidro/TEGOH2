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

    public function test_student_can_view_modules_index_bank_soal_and_show_without_answer_keys(): void
    {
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

        $this->actingAs($student)
            ->get('/modul')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Modules/Index')
                ->has('modules', 1)
            );

        $this->actingAs($student)
            ->get("/modul/{$module->slug}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Modules/Show')
                ->where('module.slug', $module->slug)
                ->has('questionsByType.SUMMATIVE', 12)
                ->missing('questionsByType.SUMMATIVE.0.accepted_answers')
                ->missing('questionsByType.SUMMATIVE.0.display_answer')
            );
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

    public function test_tutor_sees_student_monitoring_summary_and_can_view_printable_rpp(): void
    {
        $student = User::factory()->create([
            'role' => 'STUDENT',
            'status' => 'ACTIVE',
            'name' => 'Siswa Uji Informatika',
        ]);
        $tutor = User::factory()->create(['role' => 'TUTOR', 'status' => 'ACTIVE']);
        $module = LearningModule::where('slug', 'informatika-x-ipo-gerbang-logika')->firstOrFail();

        ModuleUserProgress::create([
            'learning_module_id' => $module->id,
            'user_id' => $student->id,
            'explored_gates' => ['AND', 'OR'],
            'completed_missions' => [0],
            'best_score' => 85,
            'is_passed' => true,
            'last_accessed_at' => now(),
        ]);

        $this->actingAs($tutor)
            ->get("/modul/{$module->slug}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Modules/Show')
                ->has('studentSummaries', 1)
                ->where('studentSummaries.0.student_name', 'Siswa Uji Informatika')
                ->where('studentSummaries.0.best_score', 85)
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
}
