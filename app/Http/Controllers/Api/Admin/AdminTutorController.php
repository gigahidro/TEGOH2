<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\TutorProfile;
use Illuminate\Http\Request;

class AdminTutorController extends Controller
{
    public function pending(Request $request)
    {
        $tutors = TutorProfile::with(['user', 'coverageDistricts'])
            ->where('verification_status', 'PENDING')
            ->latest()
            ->paginate($request->get('per_page', 15));

        $tutors->getCollection()->transform(function ($tutor) {
            $tutor->cv_url = $tutor->cv_full_url;
            $tutor->makeVisible(['cv_url', 'student_card_url'])->append('cv_full_url');

            if ($tutor->student_card_url && !str_starts_with($tutor->student_card_url, 'http')) {
                $tutor->student_card_url = asset('storage/' . ltrim($tutor->student_card_url, '/'));
            }

            return $tutor;
        });

        return response()->json([
            'success' => true,
            'data' => $tutors,
        ]);
    }

    public function action(Request $request, $id)
    {
        $request->validate([
            'action' => 'required|in:APPROVE,REJECT',
            'rejection_note' => 'required_if:action,REJECT|nullable|string',
        ]);

        $tutor = TutorProfile::with(['user', 'coverageDistricts'])->findOrFail($id);

        if ($request->action === 'APPROVE') {
            $tutor->update([
                'verification_status' => 'APPROVED',
                'verified_at' => now(),
                'verification_note' => null,
            ]);
        } else {
            $tutor->update([
                'verification_status' => 'REJECTED',
                'verification_note' => $request->rejection_note,
                'verified_at' => now(),
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Status verifikasi tentor berhasil diperbarui.',
            'data' => $tutor->fresh(['user', 'coverageDistricts']),
        ]);
    }
}
