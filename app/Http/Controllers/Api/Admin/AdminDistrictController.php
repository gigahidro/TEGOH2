<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\CoverageDistrict;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminDistrictController extends Controller
{
    /**
     * Tampilkan daftar wilayah jangkauan (dengan search, filter kota & status)
     */
    public function index(Request $request)
    {
        $query = CoverageDistrict::query();

        if ($request->filled('search') || $request->filled('q')) {
            $search = trim($request->input('search', $request->input('q')));
            $query->where(function ($q) use ($search) {
                $q->where('district_name', 'like', "%{$search}%")
                  ->orWhere('city', 'like', "%{$search}%")
                  ->orWhere('province', 'like', "%{$search}%");
            });
        }

        if ($request->filled('city') && $request->city !== 'ALL') {
            $query->where('city', $request->city);
        }

        if ($request->filled('province') && $request->province !== 'ALL') {
            $query->where('province', $request->province);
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
            'total' => CoverageDistrict::count(),
            'active' => CoverageDistrict::where('is_active', true)->count(),
            'inactive' => CoverageDistrict::where('is_active', false)->count(),
            'cities_count' => CoverageDistrict::distinct('city')->count('city'),
            'cities_list' => CoverageDistrict::distinct()->orderBy('city')->pluck('city'),
        ];

        if ($request->boolean('all') || $request->get('paginate') === 'false') {
            $districts = $query->orderBy('city')->orderBy('district_name')->get();
        } else {
            $perPage = (int) $request->get('per_page', 20);
            $districts = $query->orderBy('city')->orderBy('district_name')->paginate($perPage);
        }

        return response()->json([
            'success' => true,
            'stats' => $stats,
            'data' => $districts,
        ]);
    }

    /**
     * Tambah kecamatan/kota baru (default province 'Jawa Timur', is_active true).
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'district_name' => 'required|string|max:100',
            'city' => 'required|string|max:100',
            'province' => 'nullable|string|max:100',
            'is_active' => 'nullable|boolean',
        ], [
            'district_name.required' => 'Nama kecamatan wajib diisi.',
            'city.required' => 'Nama kota/kabupaten wajib diisi.',
        ]);

        $province = !empty($validated['province']) ? $validated['province'] : 'Jawa Timur';
        $isActive = $request->has('is_active') ? (bool) $request->is_active : true;

        $exists = CoverageDistrict::where('city', $validated['city'])
            ->where('district_name', $validated['district_name'])
            ->exists();

        if ($exists) {
            return response()->json([
                'success' => false,
                'message' => 'Kecamatan di kota tersebut sudah terdaftar.',
            ], 422);
        }

        $district = CoverageDistrict::create([
            'district_name' => $validated['district_name'],
            'city' => $validated['city'],
            'province' => $province,
            'is_active' => $isActive,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Zona wilayah berhasil ditambahkan.',
            'data' => $district,
        ], 201);
    }

    /**
     * Detail zona wilayah.
     */
    public function show($id)
    {
        $district = CoverageDistrict::findOrFail($id);

        $tutorsCount = DB::table('tutor_coverage_areas')->where('district_id', $district->id)->count();
        $bookingsCount = DB::table('bookings')->where('district_id', $district->id)->count();
        $usersCount = DB::table('users')->where('district_id', $district->id)->count();

        return response()->json([
            'success' => true,
            'data' => $district,
            'meta' => [
                'tutors_count' => $tutorsCount,
                'bookings_count' => $bookingsCount,
                'users_count' => $usersCount,
                'is_used' => ($tutorsCount + $bookingsCount + $usersCount) > 0,
            ],
        ]);
    }

    /**
     * Edit data zona wilayah (district_name, city, province, is_active).
     */
    public function update(Request $request, $id)
    {
        $district = CoverageDistrict::findOrFail($id);

        $validated = $request->validate([
            'district_name' => 'sometimes|required|string|max:100',
            'city' => 'sometimes|required|string|max:100',
            'province' => 'nullable|string|max:100',
            'is_active' => 'nullable|boolean',
        ], [
            'district_name.required' => 'Nama kecamatan wajib diisi.',
            'city.required' => 'Nama kota/kabupaten wajib diisi.',
        ]);

        $city = $request->input('city', $district->city);
        $districtName = $request->input('district_name', $district->district_name);

        $duplicate = CoverageDistrict::where('city', $city)
            ->where('district_name', $districtName)
            ->where('id', '!=', $district->id)
            ->exists();

        if ($duplicate) {
            return response()->json([
                'success' => false,
                'message' => 'Kecamatan di kota tersebut sudah terdaftar.',
            ], 422);
        }

        $district->district_name = $districtName;
        $district->city = $city;

        if ($request->has('province')) {
            $district->province = $request->province ?: 'Jawa Timur';
        }

        if ($request->has('is_active')) {
            $district->is_active = (bool) $request->is_active;
        }

        $district->save();

        return response()->json([
            'success' => true,
            'message' => 'Zona wilayah berhasil diperbarui.',
            'data' => $district,
        ]);
    }

    /**
     * Hapus jika belum ada relasi tutor/booking/user, atau toggle is_active ke false.
     */
    public function destroy($id)
    {
        $district = CoverageDistrict::findOrFail($id);

        $isUsedInTutor = DB::table('tutor_coverage_areas')->where('district_id', $district->id)->exists();
        $isUsedInBooking = DB::table('bookings')->where('district_id', $district->id)->exists();
        $isUsedInUser = DB::table('users')->where('district_id', $district->id)->exists();

        if ($isUsedInTutor || $isUsedInBooking || $isUsedInUser) {
            $district->update(['is_active' => false]);

            return response()->json([
                'success' => true,
                'message' => 'Zona wilayah memiliki relasi aktif dengan data tentor/booking/pengguna. Status dinonaktifkan (is_active = false) demi menjaga keutuhan riwayat data.',
                'action' => 'deactivated',
                'data' => $district,
            ]);
        }

        $district->delete();

        return response()->json([
            'success' => true,
            'message' => 'Zona wilayah berhasil dihapus permanen.',
            'action' => 'deleted',
        ]);
    }
}
