<?php

namespace App\Http\Controllers;

use App\Models\TutorProfile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TutorCvController extends Controller
{
    public function __invoke(TutorProfile $tutorProfile): StreamedResponse
    {
        $path = (string) $tutorProfile->cv_url;

        // Disk publik hanya untuk CV lama yang belum dipindahkan
        foreach (['local', 'public'] as $disk) {
            if ($path !== '' && Storage::disk($disk)->exists($path)) {
                return Storage::disk($disk)->response($path, 'cv-tentor.pdf', [
                    'Content-Type' => 'application/pdf',
                    'Cache-Control' => 'private, no-store',
                    'X-Content-Type-Options' => 'nosniff',
                ]);
            }
        }

        abort(404);
    }
}
