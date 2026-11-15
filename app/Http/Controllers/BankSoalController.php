<?php

namespace App\Http\Controllers;

use App\Models\Material;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class BankSoalController extends Controller
{
    /**
     * Tampilkan halaman Bank Soal & Modul Belajar sesuai Figma.
     */
    public function index(Request $request)
    {
        $subject = $request->query('subject', '');
        $query = $request->query('q', '');
        $category = $request->query('category', '');

        $materialsQuery = DB::table('materials')
            ->select('materials.*')
            ->orderBy('created_at', 'desc');

        if ($subject) {
            $materialsQuery->where('subject_name', $subject);
        }

        if ($category) {
            $materialsQuery->where('category', $category);
        }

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

        // Hitung total materi per 4 kategori mata pelajaran utama (Figma: Matematika, IPA, Bahasa, IPS)
        $subjectStats = [
            'Matematika' => [
                'name' => 'Matematika',
                'question_label' => '450+ Soal',
                'count' => DB::table('materials')->where('subject_name', 'Matematika')->count(),
                'icon' => 'math',
                'color' => 'blue',
            ],
            'IPA' => [
                'name' => 'IPA',
                'question_label' => '320+ Soal',
                'count' => DB::table('materials')->where('subject_name', 'IPA')->count(),
                'icon' => 'science',
                'color' => 'emerald',
            ],
            'Bahasa' => [
                'name' => 'Bahasa',
                'question_label' => '280+ Soal',
                'count' => DB::table('materials')->where('subject_name', 'Bahasa')->count(),
                'icon' => 'language',
                'color' => 'amber',
            ],
            'IPS' => [
                'name' => 'IPS',
                'question_label' => '190+ Soal',
                'count' => DB::table('materials')->where('subject_name', 'IPS')->count(),
                'icon' => 'social',
                'color' => 'indigo',
            ],
        ];

        return Inertia::render('Student/BankSoal', [
            'materials' => $materials,
            'subjectStats' => $subjectStats,
            'selectedSubject' => $subject,
            'searchQuery' => $query,
            'selectedCategory' => $category,
        ]);
    }

    /**
     * Unduh berkas modul / bank soal PDF secara aman.
     */
    public function download($id)
    {
        $material = DB::table('materials')->where('id', $id)->first();
        if (!$material) {
            abort(404, 'Materi tidak ditemukan.');
        }

        // Increment hitungan unduh
        DB::table('materials')->where('id', $id)->increment('download_count');

        if (!empty($material->external_url)) {
            return redirect()->away($material->external_url);
        }

        $disk = config('filesystems.default');
        
        if (!empty($material->storage_key) && Storage::disk($disk)->exists($material->storage_key)) {
            if ($disk === 'r2') {
                $url = config('filesystems.disks.r2.url');
                if ($url) {
                    return redirect()->away(rtrim($url, '/') . '/' . ltrim($material->storage_key, '/'));
                }
            }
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

        return response("Dokumen soal: {$material->title}\nDeskripsi: {$material->description}\n\n[Diterbitkan resmi oleh TEGOH (tegoh.id)]", 200, [
            'Content-Type' => 'text/plain',
            'Content-Disposition' => 'attachment; filename="' . $material->title . '.txt"',
        ]);
    }
}
