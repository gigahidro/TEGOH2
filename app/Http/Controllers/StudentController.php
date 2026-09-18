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
            ->get();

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

        // Ambil riwayat review (dummy untuk sekarang, bisa query ke tabel reviews)
        $reviews = [];

        return Inertia::render('Student/TutorProfile', [
            'tutor' => $tutor,
            'reviews' => $reviews
        ]);
    }
}
