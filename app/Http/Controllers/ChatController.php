<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;
use App\Models\ChatMessage;
use App\Events\MessageSent;

class ChatController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $chats = [];

        if ($user->role === 'TUTOR') {
            $tutorProfile = DB::table('tutor_profiles')->where('user_id', $user->id)->first();
            if ($tutorProfile) {
                $chats = DB::table('bookings')
                    ->join('users', 'bookings.student_id', '=', 'users.id')
                    ->where('bookings.tutor_id', $tutorProfile->id)
                    ->select('bookings.id as booking_id', 'users.name as partner_name', 'users.avatar_url', 'bookings.subject_name')
                    ->get();
            }
        } else {
            $chats = DB::table('bookings')
                ->join('tutor_profiles', 'bookings.tutor_id', '=', 'tutor_profiles.id')
                ->join('users', 'tutor_profiles.user_id', '=', 'users.id')
                ->where('bookings.student_id', $user->id)
                ->select('bookings.id as booking_id', 'users.name as partner_name', 'users.avatar_url', 'bookings.subject_name')
                ->get();
        }

        return Inertia::render('Chat/Index', [
            'chats' => $chats
        ]);
    }

    public function show($bookingId)
    {
        $user = auth()->user();

        // Validasi apakah user berhak mengakses booking ini
        $booking = DB::table('bookings')->where('id', $bookingId)->first();
        if (!$booking) return abort(404);

        $isStudent = $booking->student_id === $user->id;
        
        $tutorProfile = DB::table('tutor_profiles')->where('id', $booking->tutor_id)->first();
        $isTutor = $tutorProfile && $tutorProfile->user_id === $user->id;

        if (!$isStudent && !$isTutor) {
            return abort(403, 'Unauthorized chat access');
        }

        // Ambil nama partner chat
        $partnerName = 'Partner';
        if ($isStudent) {
            $tutorUser = DB::table('users')->where('id', $tutorProfile->user_id)->first();
            $partnerName = $tutorUser->name;
        } else {
            $studentUser = DB::table('users')->where('id', $booking->student_id)->first();
            $partnerName = $studentUser->name;
        }

        $messages = ChatMessage::where('booking_id', $bookingId)
            ->orderBy('created_at', 'asc')
            ->get();

        return Inertia::render('Chat/Show', [
            'bookingId' => $bookingId,
            'messages' => $messages,
            'partnerName' => $partnerName,
            'currentUserId' => $user->id
        ]);
    }

    public function store(Request $request, $bookingId)
    {
        $request->validate(['message' => 'required|string']);

        $message = ChatMessage::create([
            'booking_id' => $bookingId,
            'sender_id' => auth()->id(),
            'message' => $request->message,
        ]);

        // Siarkan lewat Reverb
        broadcast(new MessageSent($message))->toOthers();

        return response()->json(['status' => 'success', 'message' => $message]);
    }
}
