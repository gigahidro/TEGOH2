<?php

namespace App\Http\Controllers;

use App\Models\CoverageDistrict;
use App\Models\TutorProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class StudentController extends Controller
{
    protected array $availableSubjects = [
        'Matematika SMA',
        'Fisika SMA',
        'Kimia SMA',
        'Biologi SMA',
        'Bahasa Inggris SMA',
        'Bahasa Indonesia SMA',
        'Ekonomi SMA',
        'Geografi SMA',
        'Sosiologi SMA',
        'Sejarah SMA',
        'Persiapan UTBK/SNBT',
    ];

    public function search(Request $request)
    {
        $query = $request->input('q', '');
        $subject = $request->input('subject', '');
        $districtId = $request->input('district_id');

        // Jika murid sedang login dan belum memilih filter distrik manual, gunakan distrik domisili murid
        $user = auth()->user();
        $isDefaultDistrict = false;
        if (!$request->has('district_id') && $user && $user->role === 'STUDENT' && $user->district_id) {
            $districtId = $user->district_id;
            $isDefaultDistrict = true;
        }

        $tutorsQuery = DB::table('tutor_profiles')
            ->join('users', 'tutor_profiles.user_id', '=', 'users.id')
            ->select('tutor_profiles.*', 'users.name', 'users.avatar_url', 'users.phone')
            ->where('users.role', 'TUTOR')
            ->where('tutor_profiles.verification_status', 'APPROVED');

        if ($districtId) {
            $tutorsQuery->whereExists(function ($q) use ($districtId) {
                $q->select(DB::raw(1))
                    ->from('tutor_coverage_areas')
                    ->whereColumn('tutor_coverage_areas.tutor_id', 'tutor_profiles.id')
                    ->where('tutor_coverage_areas.district_id', $districtId);
            });
        }

        if ($subject) {
            $tutorsQuery->where(function ($q) use ($subject) {
                $q->whereJsonContains('tutor_profiles.subjects', $subject)
                  ->orWhere('tutor_profiles.major', 'like', "%{$subject}%");
            });
        }

        if ($query) {
            $tutorsQuery->where(function ($q) use ($query) {
                $q->where('users.name', 'like', "%{$query}%")
                  ->orWhere('tutor_profiles.university', 'like', "%{$query}%")
                  ->orWhere('tutor_profiles.major', 'like', "%{$query}%")
                  ->orWhere('tutor_profiles.bio', 'like', "%{$query}%");
            });
        }

        $tutors = $tutorsQuery->orderBy('tutor_profiles.rating_avg', 'desc')->get()->map(function ($tutor) {
            $tutor->avatar_full_url = $tutor->avatar_url ? asset('storage/' . $tutor->avatar_url) : null;
            $tutor->subjects_list = is_string($tutor->subjects) ? json_decode($tutor->subjects, true) : ($tutor->subjects ?? []);
            
            // Ambil daftar nama distrik yang dicakup tentor
            $districts = DB::table('tutor_coverage_areas')
                ->join('coverage_districts', 'tutor_coverage_areas.district_id', '=', 'coverage_districts.id')
                ->where('tutor_coverage_areas.tutor_id', $tutor->id)
                ->pluck('coverage_districts.district_name')
                ->toArray();
            $tutor->coverage_names = $districts;

            return $tutor;
        });

        $allDistricts = CoverageDistrict::where('is_active', true)
            ->orderBy('city')
            ->orderBy('district_name')
            ->get(['id', 'city', 'district_name']);

        $selectedDistrict = $districtId ? CoverageDistrict::find($districtId) : null;

        return Inertia::render('Student/Search', [
            'tutors' => $tutors,
            'query' => $query,
            'selectedSubject' => $subject,
            'selectedDistrictId' => $districtId ? (int)$districtId : null,
            'selectedDistrict' => $selectedDistrict,
            'isDefaultDistrict' => $isDefaultDistrict,
            'districts' => $allDistricts,
            'availableSubjects' => $this->availableSubjects,
        ]);
    }

    public function showTutor($id)
    {
        $tutor = DB::table('tutor_profiles')
            ->join('users', 'tutor_profiles.user_id', '=', 'users.id')
            ->select('tutor_profiles.*', 'users.name', 'users.avatar_url', 'users.phone')
            ->where('tutor_profiles.id', $id)
            ->first();

        if (!$tutor) return abort(404);

        $tutor->avatar_full_url = $tutor->avatar_url ? asset('storage/' . $tutor->avatar_url) : null;
        $tutor->subjects_list = is_string($tutor->subjects) ? json_decode($tutor->subjects, true) : ($tutor->subjects ?? []);

        // Ambil jangkauan distrik
        $coverageDistricts = DB::table('tutor_coverage_areas')
            ->join('coverage_districts', 'tutor_coverage_areas.district_id', '=', 'coverage_districts.id')
            ->where('tutor_coverage_areas.tutor_id', $id)
            ->select('coverage_districts.id', 'coverage_districts.city', 'coverage_districts.district_name')
            ->get();
        $tutor->coverage_districts = $coverageDistricts;

        // Ambil jadwal ketersediaan jam (heatmap)
        $availabilitySlots = DB::table('availability_slots')
            ->where('tutor_id', $id)
            ->where('is_active', true)
            ->orderBy('day_of_week', 'asc')
            ->get();

        // Ambil riwayat review
        $reviews = DB::table('reviews')
            ->join('users', 'reviews.student_id', '=', 'users.id')
            ->where('reviews.tutor_id', $id)
            ->select('reviews.*', 'users.name as student_name', 'users.avatar_url as student_avatar_url')
            ->orderBy('reviews.created_at', 'desc')
            ->get()
            ->map(function ($rev) {
                $rev->student_avatar_full_url = $rev->student_avatar_url ? asset('storage/' . $rev->student_avatar_url) : null;
                return $rev;
            });

        return Inertia::render('Student/TutorProfile', [
            'tutor' => $tutor,
            'availabilitySlots' => $availabilitySlots,
            'reviews' => $reviews
        ]);
    }
}
