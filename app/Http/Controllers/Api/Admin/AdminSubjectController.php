<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Material;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminSubjectController extends Controller
{
    /**
     * Tampilkan daftar mata pelajaran (dengan pagination atau seluruhnya, filter pencarian & status)
     */
    public function index(Request $request)
    {
        $query = Subject::query();

        if ($request->filled('search') || $request->filled('q')) {
            $search = trim($request->input('search', $request->input('q')));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('slug', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category') && $request->category !== 'ALL') {
            $query->where('category', $request->category);
        }

        if ($request->has('is_active') && $request->is_active !== '' && $request->is_active !== null) {
            $isActive = filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($isActive !== null) {
                $query->where('is_active', $isActive);
            }
        } elseif ($request->filled('status') && $request->status !== 'ALL') {
            $status = strtoupper($request->status);
            if ($status === 'ACTIVE') {
                $query->where('is_active', true);
            } elseif ($status === 'INACTIVE') {
                $query->where('is_active', false);
            }
        }

        $stats = [
            'total' => Subject::count(),
            'active' => Subject::where('is_active', true)->count(),
            'inactive' => Subject::where('is_active', false)->count(),
        ];

        if ($request->boolean('all') || $request->get('paginate') === 'false') {
            $subjects = $query->orderBy('name')->get();
        } else {
            $perPage = (int) $request->get('per_page', 20);
            $subjects = $query->orderBy('id', 'desc')->paginate($perPage);
        }

        return response()->json([
            'success' => true,
            'stats' => $stats,
            'data' => $subjects,
        ]);
    }

    /**
     * Tambah mata pelajaran baru dengan auto-generate slug.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:subjects,name',
            'slug' => 'nullable|string|max:120|unique:subjects,slug',
            'category' => 'nullable|string|max:50',
            'is_active' => 'nullable|boolean',
        ], [
            'name.required' => 'Nama mata pelajaran wajib diisi.',
            'name.unique' => 'Nama mata pelajaran sudah terdaftar.',
            'slug.unique' => 'Slug mata pelajaran sudah digunakan.',
        ]);

        $slug = !empty($validated['slug']) ? Str::slug($validated['slug']) : Str::slug($validated['name']);

        // Handle collision jika slug bentrok
        $originalSlug = $slug;
        $counter = 1;
        while (Subject::where('slug', $slug)->exists()) {
            $slug = "{$originalSlug}-{$counter}";
            $counter++;
        }

        $isActive = $request->has('is_active') ? (bool) $request->is_active : true;

        $subject = Subject::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'category' => $validated['category'] ?? null,
            'is_active' => $isActive,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Mata pelajaran berhasil ditambahkan.',
            'data' => $subject,
        ], 201);
    }

    /**
     * Tampilkan detail mata pelajaran.
     */
    public function show($id)
    {
        $subject = Subject::findOrFail($id);

        $isUsedInBooking = Booking::where('subject_name', $subject->name)->exists();
        $isUsedInTutor = DB::table('tutor_profiles')
            ->where(function ($q) use ($subject) {
                $q->whereJsonContains('subjects', $subject->name)
                  ->orWhere('subjects', 'like', '%"' . $subject->name . '"%');
            })->exists();

        return response()->json([
            'success' => true,
            'data' => $subject,
            'meta' => [
                'is_used' => $isUsedInBooking || $isUsedInTutor,
                'used_in_bookings' => $isUsedInBooking,
                'used_in_tutors' => $isUsedInTutor,
            ],
        ]);
    }

    /**
     * Edit data mata pelajaran (nama, slug, category, is_active).
     */
    public function update(Request $request, $id)
    {
        $subject = Subject::findOrFail($id);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100', Rule::unique('subjects', 'name')->ignore($subject->id)],
            'slug' => ['nullable', 'string', 'max:120', Rule::unique('subjects', 'slug')->ignore($subject->id)],
            'category' => 'nullable|string|max:50',
            'is_active' => 'nullable|boolean',
        ], [
            'name.required' => 'Nama mata pelajaran wajib diisi.',
            'name.unique' => 'Nama mata pelajaran sudah terdaftar.',
            'slug.unique' => 'Slug mata pelajaran sudah digunakan.',
        ]);

        if ($request->has('name')) {
            $subject->name = $validated['name'];
            if ($request->filled('slug')) {
                $subject->slug = Str::slug($validated['slug']);
            } elseif ($subject->isDirty('name')) {
                $baseSlug = Str::slug($validated['name']);
                $slug = $baseSlug;
                $counter = 1;
                while (Subject::where('slug', $slug)->where('id', '!=', $subject->id)->exists()) {
                    $slug = "{$baseSlug}-{$counter}";
                    $counter++;
                }
                $subject->slug = $slug;
            }
        } elseif ($request->filled('slug')) {
            $subject->slug = Str::slug($validated['slug']);
        }

        if ($request->has('category')) {
            $subject->category = $validated['category'];
        }

        if ($request->has('is_active')) {
            $subject->is_active = (bool) $request->is_active;
        }

        $subject->save();

        return response()->json([
            'success' => true,
            'message' => 'Mata pelajaran berhasil diperbarui.',
            'data' => $subject,
        ]);
    }

    /**
     * Hapus mata pelajaran jika belum terkait data booking/tentor, atau toggle is_active ke false.
     */
    public function destroy($id)
    {
        $subject = Subject::findOrFail($id);

        $isUsedInBooking = Booking::where('subject_name', $subject->name)->exists();
        $isUsedInTutor = DB::table('tutor_profiles')
            ->where(function ($q) use ($subject) {
                $q->whereJsonContains('subjects', $subject->name)
                  ->orWhere('subjects', 'like', '%"' . $subject->name . '"%');
            })->exists();
        $isUsedInMaterial = Material::where('subject_name', $subject->name)->exists();

        if ($isUsedInBooking || $isUsedInTutor || $isUsedInMaterial) {
            $subject->update(['is_active' => false]);

            return response()->json([
                'success' => true,
                'message' => 'Mata pelajaran memiliki relasi aktif dengan data booking/tentor/materi. Status dinonaktifkan (is_active = false) demi menjaga keutuhan riwayat data.',
                'action' => 'deactivated',
                'data' => $subject,
            ]);
        }

        $subject->delete();

        return response()->json([
            'success' => true,
            'message' => 'Mata pelajaran berhasil dihapus permanen.',
            'action' => 'deleted',
        ]);
    }
}
