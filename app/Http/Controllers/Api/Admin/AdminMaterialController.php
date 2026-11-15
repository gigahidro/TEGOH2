<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Material;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdminMaterialController extends Controller
{
    public function index(Request $request)
    {
        $query = Material::with('uploader:id,name,email')->latest();

        if ($request->filled('q')) {
            $search = $request->q;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('subject_name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('subject_name')) {
            $query->where('subject_name', $request->subject_name);
        }

        $perPage = (int) $request->get('per_page', 20);
        $materials = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $materials,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:200',
            'subject_name' => 'required|string|max:100',
            'category' => 'required|in:MATERI,BANK_SOAL',
            'education_level' => 'nullable|string|max:20',
            'description' => 'nullable|string',
            'file' => 'nullable|required_without:external_url|file|mimes:pdf,doc,docx,ppt,pptx,zip|max:25600',
            'external_url' => 'nullable|required_without:file|url|max:1000',
        ]);

        $externalUrl = null;
        $storagePath = null;
        $fileType = 'DOCUMENT';
        $fileSizeKb = 0;

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $extension = strtolower($file->getClientOriginalExtension());
            
            $fileType = 'DOCUMENT';
            if ($extension === 'pdf') {
                $fileType = 'PDF';
            } elseif (in_array($extension, ['ppt', 'pptx'])) {
                $fileType = 'SLIDE';
            }

            $fileSizeKb = (int) round($file->getSize() / 1024);

            $disk = config('filesystems.default');
            $filename = Str::uuid() . '.' . $extension;
            $storagePath = $file->storeAs('materials', $filename, $disk);
        } else {
            $externalUrl = $request->external_url;
            $fileType = (str_contains(strtolower($externalUrl), 'drive.google.com') || str_contains(strtolower($externalUrl), 'docs.google.com'))
                ? 'GDRIVE'
                : 'LINK';
            $storagePath = null;
            $fileSizeKb = 0;
        }

        $material = Material::create([
            'uploaded_by' => $request->user()->id,
            'subject_name' => $request->subject_name,
            'title' => $request->title,
            'category' => $request->category,
            'education_level' => $request->education_level ?? 'SMA',
            'description' => $request->description,
            'external_url' => $externalUrl,
            'storage_key' => $storagePath,
            'file_type' => $fileType,
            'file_size_kb' => $fileSizeKb,
            'download_count' => 0,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Materi/Bank Soal berhasil diunggah.',
            'data' => $material->fresh('uploader:id,name,email'),
        ], 201);
    }

    public function destroy($id)
    {
        $material = Material::findOrFail($id);

        $disk = config('filesystems.default');
        if (!empty($material->storage_key) && Storage::disk($disk)->exists($material->storage_key)) {
            Storage::disk($disk)->delete($material->storage_key);
        }

        $material->delete();

        return response()->json([
            'success' => true,
            'message' => 'Materi/Bank Soal berhasil dihapus.',
        ]);
    }
}
