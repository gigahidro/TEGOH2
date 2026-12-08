<?php

namespace App\Http\Controllers;

use App\Models\LearningModule;
use App\Models\Material;
use App\Models\ModuleUserProgress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class BankSoalController extends Controller
{
    /**
     * Tampilkan halaman Bank Soal & Modul Belajar.
     */
    public function index(Request $request)
    {
        $subject = trim($request->query('subject', ''));
        $query = trim($request->query('q', ''));
        $category = strtoupper(trim($request->query('category', ''))); // 'MATERI', 'BANK_SOAL', or empty for all

        $materialsQuery = Material::query()->orderBy('created_at', 'desc');

        // Filter Subject (baik kategori kluster maupun nama mapel spesifik)
        if ($subject) {
            if (strcasecmp($subject, 'Matematika') === 0) {
                $materialsQuery->where('subject_name', 'like', 'Matematika%');
            } elseif (strcasecmp($subject, 'IPA') === 0) {
                $materialsQuery->where(function ($q) {
                    $q->where('subject_name', 'like', 'Fisika%')
                      ->orWhere('subject_name', 'like', 'Kimia%')
                      ->orWhere('subject_name', 'like', 'Biologi%')
                      ->orWhere('subject_name', 'like', 'IPA%');
                });
            } elseif (strcasecmp($subject, 'Bahasa') === 0) {
                $materialsQuery->where('subject_name', 'like', 'Bahasa%');
            } elseif (strcasecmp($subject, 'IPS') === 0) {
                $materialsQuery->where(function ($q) {
                    $q->where('subject_name', 'like', 'Ekonomi%')
                      ->orWhere('subject_name', 'like', 'Geografi%')
                      ->orWhere('subject_name', 'like', 'Sosiologi%')
                      ->orWhere('subject_name', 'like', 'Sejarah%')
                      ->orWhere('subject_name', 'like', 'IPS%');
                });
            } else {
                $materialsQuery->where('subject_name', $subject);
            }
        }

        // Filter Category ('MATERI' vs 'BANK_SOAL')
        if (in_array($category, ['MATERI', 'BANK_SOAL'])) {
            $materialsQuery->where('category', $category);
        }

        // Pencarian Teks
        if ($query) {
            $materialsQuery->where(function ($q) use ($query) {
                $q->where('title', 'like', "%{$query}%")
                  ->orWhere('description', 'like', "%{$query}%")
                  ->orWhere('subject_name', 'like', "%{$query}%");
            });
        }

        $materials = $materialsQuery->get()->map(function ($item) {
            $item->download_url = route('bank_soal.download', $item->id);
            return $item;
        });

        // Hitung total materi per 4 kategori mata pelajaran utama secara RIIL dari database
        $mathCount = Material::where('subject_name', 'like', 'Matematika%')->count();
        $ipaCount = Material::where(function ($q) {
            $q->where('subject_name', 'like', 'Fisika%')
              ->orWhere('subject_name', 'like', 'Kimia%')
              ->orWhere('subject_name', 'like', 'Biologi%')
              ->orWhere('subject_name', 'like', 'IPA%');
        })->count();
        $bahasaCount = Material::where('subject_name', 'like', 'Bahasa%')->count();
        $ipsCount = Material::where(function ($q) {
            $q->where('subject_name', 'like', 'Ekonomi%')
              ->orWhere('subject_name', 'like', 'Geografi%')
              ->orWhere('subject_name', 'like', 'Sosiologi%')
              ->orWhere('subject_name', 'like', 'Sejarah%')
              ->orWhere('subject_name', 'like', 'IPS%');
        })->count();

        $subjectStats = [
            'Matematika' => [
                'name' => 'Matematika',
                'question_label' => $mathCount > 0 ? "{$mathCount} Berkas" : 'Belum Ada',
                'count' => $mathCount,
                'icon' => 'math',
                'color' => 'blue',
            ],
            'IPA' => [
                'name' => 'IPA',
                'question_label' => $ipaCount > 0 ? "{$ipaCount} Berkas" : 'Belum Ada',
                'count' => $ipaCount,
                'icon' => 'science',
                'color' => 'emerald',
            ],
            'Bahasa' => [
                'name' => 'Bahasa',
                'question_label' => $bahasaCount > 0 ? "{$bahasaCount} Berkas" : 'Belum Ada',
                'count' => $bahasaCount,
                'icon' => 'language',
                'color' => 'amber',
            ],
            'IPS' => [
                'name' => 'IPS',
                'question_label' => $ipsCount > 0 ? "{$ipsCount} Berkas" : 'Belum Ada',
                'count' => $ipsCount,
                'icon' => 'social',
                'color' => 'indigo',
            ],
        ];

        // Daftar mapel spesifik yang memiliki modul/soal untuk filter cepat
        $availableSubjects = Material::select('subject_name', DB::raw('count(*) as count'))
            ->groupBy('subject_name')
            ->orderBy('count', 'desc')
            ->get();

        // Hitungan per kategori: Semua, Modul Belajar, Bank Soal
        $categoryCounts = [
            'ALL' => Material::count(),
            'MATERI' => Material::where('category', 'MATERI')->count(),
            'BANK_SOAL' => Material::where('category', 'BANK_SOAL')->count(),
        ];

        $learningModules = LearningModule::where('is_published', true)
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function (LearningModule $mod) use ($request) {
                $user = $request->user();
                $progress = $user
                    ? ModuleUserProgress::where('learning_module_id', $mod->id)
                        ->where('user_id', $user->id)
                        ->first()
                    : null;

                return [
                    'id' => $mod->id,
                    'slug' => $mod->slug,
                    'title' => $mod->title,
                    'subject_name' => $mod->subject_name,
                    'grade_level' => $mod->grade_level,
                    'duration_label' => $mod->duration_label,
                    'summary' => $mod->summary,
                    'best_score' => $progress?->best_score,
                    'is_passed' => (bool) ($progress?->is_passed ?? false),
                ];
            });

        return Inertia::render('Student/BankSoal', [
            'learningModules' => $learningModules,
            'materials' => $materials,
            'subjectStats' => $subjectStats,
            'availableSubjects' => $availableSubjects,
            'categoryCounts' => $categoryCounts,
            'selectedSubject' => $subject,
            'searchQuery' => $query,
            'selectedCategory' => $category,
        ]);
    }

    /**
     * Unduh atau buka berkas modul / bank soal PDF secara aman.
     */
    public function download($id)
    {
        $material = Material::find($id);
        if (!$material) {
            abort(404, 'Materi tidak ditemukan.');
        }

        // Increment hitungan unduh
        $material->increment('download_count');

        if (!empty($material->external_url)) {
            return redirect()->away($material->external_url);
        }

        // Jika file_url accessor menghasilkan URL publik (misal Cloudflare R2)
        if (!empty($material->file_url)) {
            return redirect()->away($material->file_url);
        }

        $disk = config('filesystems.default');
        
        if (!empty($material->storage_key) && Storage::disk($disk)->exists($material->storage_key)) {
            return Storage::disk($disk)->download($material->storage_key, $material->title . '.' . strtolower($material->file_type ?? 'pdf'));
        }

        if (!empty($material->storage_key)) {
            $filePath = storage_path('app/public/' . $material->storage_key);
            if (file_exists($filePath)) {
                return response()->download($filePath, $material->title . '.' . strtolower($material->file_type ?? 'pdf'));
            }
        }

        // Fallback jika file fisik belum ada: berikan dummy PDF respons valid
        $samplePath = storage_path('app/public/materials/sample_bank_soal.pdf');
        if (file_exists($samplePath)) {
            return response()->download($samplePath, $material->title . '.pdf');
        }

        return response("Dokumen: {$material->title}\nDeskripsi: {$material->description}\n\n[Diterbitkan resmi oleh TEGOH (tegoh.id)]", 200, [
            'Content-Type' => 'text/plain',
            'Content-Disposition' => 'attachment; filename="' . $material->title . '.txt"',
        ]);
    }
}
