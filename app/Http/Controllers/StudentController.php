<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;
use App\Models\User;

class StudentController extends Controller
{
    public function search(Request $request)
    {
        $query = $request->input('q', '');

        // Cari tentor berdasarkan nama user, atau universitas/jurusan
        $tutors = DB::table('tutor_profiles')
            ->join('users', 'tutor_profiles.user_id', '=', 'users.id')
            ->select('tutor_profiles.*', 'users.name', 'users.avatar_url')
            ->where('users.role', 'TUTOR')
            ->where(function($q) use ($query) {
                if ($query) {
                    $q->where('users.name', 'like', "%{$query}%")
                      ->orWhere('tutor_profiles.university', 'like', "%{$query}%")
                      ->orWhere('tutor_profiles.major', 'like', "%{$query}%");
                }
            })
            ->get()
            ->map(function ($tutor) {
                $tutor->avatar_full_url = $tutor->avatar_url ? asset('storage/' . $tutor->avatar_url) : null;
                return $tutor;
            });

        return Inertia::render('Student/Search', [
            'tutors' => $tutors,
            'query' => $query
        ]);
    }

    public function showTutor($id)
    {
        $tutor = DB::table('tutor_profiles')
            ->join('users', 'tutor_profiles.user_id', '=', 'users.id')
            ->select('tutor_profiles.*', 'users.name', 'users.avatar_url')
            ->where('tutor_profiles.id', $id)
            ->first();

        if (!$tutor) return abort(404);

        $tutor->avatar_full_url = $tutor->avatar_url ? asset('storage/' . $tutor->avatar_url) : null;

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
            'reviews' => $reviews
        ]);
    }
}
