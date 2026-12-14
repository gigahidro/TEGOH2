<?php

namespace App\Http\Controllers;

use App\Models\LearningModule;
use App\Models\ModuleAttempt;
use App\Models\ModuleUserProgress;
use App\Services\ModuleRppDocxService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class LearningModuleController extends Controller
{
    /**
     * Daftar seluruh modul pembelajaran interaktif yang dipublikasikan.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $modules = LearningModule::where('is_published', true)
            ->withCount('questions')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function (LearningModule $module) use ($user) {
                $progress = ModuleUserProgress::where('learning_module_id', $module->id)
                    ->where('user_id', $user->id)
                    ->first();

                return [
                    'id' => $module->id,
                    'slug' => $module->slug,
                    'title' => $module->title,
                    'subject_name' => $module->subject_name,
                    'grade_level' => $module->grade_level,
                    'learning_model' => $module->learning_model,
                    'duration_label' => $module->duration_label,
                    'summary' => $module->summary,
                    'passing_score' => $module->passing_score,
                    'questions_count' => $module->questions_count,
                    'progress' => $progress ? [
                        'explored_gates' => $progress->explored_gates ?? [],
                        'completed_missions' => $progress->completed_missions ?? [],
                        'best_score' => $progress->best_score,
                        'is_passed' => (bool) $progress->is_passed,
                    ] : null,
                ];
            });

        return Inertia::render('Modules/Index', [
            'modules' => $modules,
        ]);
    }

    /**
     * Tampilkan modul pembelajaran terpadu (4 Tab: RPP, Lab Simulasi, Misi Drag & Drop, Kuis Evaluasi).
     */
    public function show(Request $request, string $slug)
    {
        $user = $request->user();
        $module = LearningModule::where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();

        $progress = ModuleUserProgress::firstOrCreate(
            [
                'learning_module_id' => $module->id,
                'user_id' => $user->id,
            ],
            [
                'explored_gates' => ['AND'],
                'completed_missions' => [],
                'is_passed' => false,
                'last_accessed_at' => now(),
            ]
        );
        $progress->update(['last_accessed_at' => now()]);

        // Kirim soal tanpa membocorkan kunci jawaban ke client sebelum submit
        $questionsByType = $module->questions()
            ->get()
            ->groupBy('assessment_type')
            ->map(fn ($group) => $group->map(fn ($q) => [
                'id' => $q->id,
                'assessment_type' => $q->assessment_type,
                'question_type' => $q->question_type,
                'tp_code' => $q->tp_code,
                'question_text' => $q->question_text,
                'options' => $q->options,
                'points' => $q->points,
                'sort_order' => $q->sort_order,
            ])->values());

        $userAttempts = ModuleAttempt::where('learning_module_id', $module->id)
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        // Untuk Tentor/Admin: ringkasan capaian siswa (Dasbor Pemantauan TP)
        $studentSummaries = [];
        if (in_array($user->role, ['TUTOR', 'ADMIN'], true)) {
            $studentSummaries = ModuleUserProgress::with('user:id,name,school_name,grade')
                ->where('learning_module_id', $module->id)
                ->whereHas('user', fn ($q) => $q->where('role', 'STUDENT'))
                ->orderByDesc('updated_at')
                ->limit(20)
                ->get()
                ->map(fn ($p) => [
                    'student_name' => $p->user->name ?? 'Siswa',
                    'school_name' => $p->user->school_name,
                    'grade' => $p->user->grade,
                    'gates_count' => count($p->explored_gates ?? []),
                    'missions_count' => count($p->completed_missions ?? []),
                    'best_score' => $p->best_score,
                    'is_passed' => (bool) $p->is_passed,
                    'last_accessed_at' => optional($p->last_accessed_at)->format('d M Y H:i'),
                ]);
        }

        return Inertia::render('Modules/Show', [
            'module' => $module,
            'progress' => [
                'explored_gates' => $progress->explored_gates ?? ['AND'],
                'completed_missions' => $progress->completed_missions ?? [],
                'best_score' => $progress->best_score,
                'is_passed' => (bool) $progress->is_passed,
            ],
            'questionsByType' => $questionsByType,
            'attempts' => $userAttempts,
            'studentSummaries' => $studentSummaries,
        ]);
    }

    /**
     * Simpan progres eksplorasi Lab Simulasi & Misi Drag & Drop secara persisten.
     */
    public function saveProgress(Request $request, string $slug)
    {
        $module = LearningModule::where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();

        $validated = $request->validate([
            'explored_gates' => 'nullable|array',
            'explored_gates.*' => 'string|in:AND,OR,NOT,NAND,XOR',
            'completed_missions' => 'nullable|array',
            'completed_missions.*' => 'integer|min:0|max:10',
        ]);

        $progress = ModuleUserProgress::firstOrCreate(
            [
                'learning_module_id' => $module->id,
                'user_id' => $request->user()->id,
            ],
            [
                'explored_gates' => ['AND'],
                'completed_missions' => [],
            ]
        );

        if (array_key_exists('explored_gates', $validated)) {
            $mergedGates = array_values(array_unique(array_merge(
                $progress->explored_gates ?? [],
                $validated['explored_gates'] ?? []
            )));
            $progress->explored_gates = $mergedGates;
        }

        if (array_key_exists('completed_missions', $validated)) {
            $mergedMissions = array_values(array_unique(array_merge(
                $progress->completed_missions ?? [],
                $validated['completed_missions'] ?? []
            )));
            sort($mergedMissions);
            $progress->completed_missions = $mergedMissions;
        }

        $progress->last_accessed_at = now();
        $progress->save();

        return response()->json([
            'success' => true,
            'progress' => [
                'explored_gates' => $progress->explored_gates ?? [],
                'completed_missions' => $progress->completed_missions ?? [],
                'best_score' => $progress->best_score,
                'is_passed' => (bool) $progress->is_passed,
            ],
        ]);
    }

    /**
     * Koreksi jawaban kuis di server, simpan riwayat skor & perbarui ketuntasan siswa.
     */
    public function submitQuiz(Request $request, string $slug)
    {
        $module = LearningModule::where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();

        $validated = $request->validate([
            'assessment_type' => 'required|in:DIAGNOSTIC,FORMATIVE,SUMMATIVE',
            'answers' => 'required|array',
        ]);

        $assessmentType = $validated['assessment_type'];
        $submittedAnswers = $validated['answers'];

        $questions = $module->questions()
            ->where('assessment_type', $assessmentType)
            ->get();

        if ($questions->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Soal untuk jenis asesmen ini belum tersedia.',
            ], 422);
        }

        $totalScore = 0.0;
        $maxScore = 0.0;
        $mcCorrect = 0;
        $mcTotal = 0;
        $shortCorrect = 0;
        $shortTotal = 0;
        $review = [];

        foreach ($questions as $question) {
            $userAnswer = $submittedAnswers[$question->id] ?? null;
            $isCorrect = $question->isCorrectAnswer($userAnswer);

            $maxScore += (float) $question->points;
            if ($isCorrect) {
                $totalScore += (float) $question->points;
            }

            if ($question->question_type === 'MULTIPLE_CHOICE') {
                $mcTotal++;
                if ($isCorrect) {
                    $mcCorrect++;
                }
                $userDisplay = ($userAnswer !== null && is_numeric($userAnswer) && isset($question->options[(int) $userAnswer]))
                    ? $question->options[(int) $userAnswer]
                    : 'Tidak dijawab';
            } else {
                $shortTotal++;
                if ($isCorrect) {
                    $shortCorrect++;
                }
                $userDisplay = ($userAnswer !== null && trim((string) $userAnswer) !== '')
                    ? (string) $userAnswer
                    : 'Tidak dijawab';
            }

            $review[] = [
                'question_id' => $question->id,
                'question_type' => $question->question_type,
                'tp_code' => $question->tp_code,
                'question_text' => $question->question_text,
                'user_answer_display' => $userDisplay,
                'correct_answer_display' => $question->display_answer,
                'is_correct' => $isCorrect,
                'points_earned' => $isCorrect ? (float) $question->points : 0.0,
                'points_max' => (float) $question->points,
                'explanation' => $question->explanation,
            ];
        }

        $percentage = $maxScore > 0 ? round(($totalScore / $maxScore) * 100, 2) : 0.0;
        $isPassed = $percentage >= $module->passing_score;

        $attempt = ModuleAttempt::create([
            'learning_module_id' => $module->id,
            'user_id' => $request->user()->id,
            'assessment_type' => $assessmentType,
            'score' => round($totalScore, 2),
            'max_score' => round($maxScore, 2),
            'percentage' => $percentage,
            'mc_correct' => $mcCorrect,
            'mc_total' => $mcTotal,
            'short_correct' => $shortCorrect,
            'short_total' => $shortTotal,
            'is_passed' => $isPassed,
            'answers_payload' => $review,
            'completed_at' => now(),
        ]);

        // Perbarui best_score & status ketuntasan utama jika SUMMATIVE (atau fallback jika belum pernah)
        $progress = ModuleUserProgress::firstOrCreate(
            [
                'learning_module_id' => $module->id,
                'user_id' => $request->user()->id,
            ],
            [
                'explored_gates' => ['AND'],
                'completed_missions' => [],
            ]
        );

        if ($assessmentType === 'SUMMATIVE') {
            if ($progress->best_score === null || $percentage > $progress->best_score) {
                $progress->best_score = $percentage;
            }
            if ($isPassed) {
                $progress->is_passed = true;
            }
        }
        $progress->last_accessed_at = now();
        $progress->save();

        return response()->json([
            'success' => true,
            'attempt' => $attempt,
            'review' => $review,
            'progress' => [
                'explored_gates' => $progress->explored_gates ?? [],
                'completed_missions' => $progress->completed_missions ?? [],
                'best_score' => $progress->best_score,
                'is_passed' => (bool) $progress->is_passed,
            ],
        ]);
    }

    /**
     * Halaman cetak / pratinjau resmi RPP & Modul Ajar (untuk dokumentasi PP).
     */
    public function printRpp(string $slug)
    {
        $module = LearningModule::where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();

        return Inertia::render('Modules/PrintRpp', [
            'module' => $module,
        ]);
    }

    /**
     * Unduh perangkat ajar / modul dalam format Microsoft Word (.docx).
     */
    public function downloadDocx(string $slug, ModuleRppDocxService $docxService)
    {
        $module = LearningModule::where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();

        $downloadName = "{$module->slug}.docx";
        $headers = [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ];

        $tempPath = $docxService->generateTempFile($module);
        return response()->download($tempPath, $downloadName, $headers)->deleteFileAfterSend(true);
    }

    /**
     * Arahkan user TEGOH yang sudah login ke layanan terpisah TEGOH Learning Lab (lab.tegoh.id)
     * menggunakan token SSO bertanda tangan HMAC-SHA256 berumur singkat.
     */
    public function launchExternalLab(Request $request)
    {
        $user = $request->user();
        $baseUrl = (string) config('services.learning_lab.url', 'https://lab.tegoh.id');
        $secret = (string) config('services.learning_lab.sso_secret', '');

        if ($secret === '') {
            return redirect()->away($baseUrl);
        }

        $payload = [
            'user_id' => (string) $user->id,
            'name' => (string) $user->name,
            'role' => (string) $user->role,
            'grade' => (string) ($user->grade ?: 'X SMA'),
            'exp' => time() + 60,
        ];

        $b64Url = static fn (string $raw): string => rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
        $encodedPayload = $b64Url(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        $signature = $b64Url(hash_hmac('sha256', $encodedPayload, $secret, true));
        $token = "{$encodedPayload}.{$signature}";

        return redirect()->away("{$baseUrl}/sso?token=" . urlencode($token));
    }
}
