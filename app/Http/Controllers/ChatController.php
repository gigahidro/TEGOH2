<?php

namespace App\Http\Controllers;

use App\Events\MessageSent;
use App\Models\Booking;
use App\Models\ChatMessage;
use App\Models\TutorProfile;
use App\Models\User;
use App\Services\ChatAttachmentService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ChatController extends Controller
{
    /**
     * Tampilkan daftar percakapan aktif berdasarkan sesi booking (Figma: chat siswa / chat tentor).
     */
    public function index()
    {
        $user = auth()->user();
        $isTutor = $user->role === 'TUTOR';

        $bookingsQuery = Booking::query();

        if ($isTutor) {
            $tutorProfile = TutorProfile::where('user_id', $user->id)->first();
            if (!$tutorProfile) {
                return Inertia::render('Chat/Index', [
                    'chats' => [],
                    'isTutor' => true,
                ]);
            }
            $bookingsQuery->where('tutor_id', $tutorProfile->id)
                ->with(['student.district']);
        } else {
            $bookingsQuery->where('student_id', $user->id)
                ->with(['tutor.user']);
        }

        $bookings = $bookingsQuery->get();

        $chats = $bookings->map(function ($booking) use ($user, $isTutor) {
            // Partner info
            if ($isTutor) {
                $partner = $booking->student;
                $partnerName = $partner ? $partner->name : 'Murid';
                $partnerAvatar = $partner && $partner->avatar_url ? asset('storage/' . $partner->avatar_url) : null;
                $partnerSubtext = ($partner?->school_name ?? 'Siswa SMA') . ($partner?->grade ? ' • ' . $partner->grade : '');
            } else {
                $partner = $booking->tutor?->user;
                $partnerName = $partner ? $partner->name : 'Tentor';
                $partnerAvatar = $partner && $partner->avatar_url ? asset('storage/' . $partner->avatar_url) : null;
                $partnerSubtext = ($booking->tutor?->university ?? 'Tentor Resmi') . ($booking->tutor?->major ? ' • ' . $booking->tutor->major : '');
            }

            // Pesan Terakhir
            $lastMessage = ChatMessage::where('booking_id', $booking->id)
                ->orderBy('created_at', 'desc')
                ->first();

            // Hitung unread messages
            $unreadCount = ChatMessage::where('booking_id', $booking->id)
                ->where('sender_id', '!=', $user->id)
                ->where('is_read', false)
                ->count();

            // Format Waktu Pesan Terakhir
            $formattedTime = '';
            $sortTimestamp = $booking->created_at ? $booking->created_at->timestamp : 0;

            if ($lastMessage && $lastMessage->created_at) {
                $createdAt = Carbon::parse($lastMessage->created_at);
                $sortTimestamp = $createdAt->timestamp;

                if ($createdAt->isToday()) {
                    $formattedTime = $createdAt->format('H:i');
                } elseif ($createdAt->isYesterday()) {
                    $formattedTime = 'Kemarin';
                } elseif ($createdAt->greaterThan(now()->subDays(6))) {
                    $indonesianDays = [
                        0 => 'Minggu', 1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu',
                        4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu'
                    ];
                    $formattedTime = $indonesianDays[$createdAt->dayOfWeek] ?? $createdAt->format('D');
                } else {
                    $formattedTime = $createdAt->format('d M');
                }
            } elseif ($booking->scheduled_date) {
                $formattedTime = Carbon::parse($booking->scheduled_date)->format('d M');
            }

            $lastMessageText = 'Belum ada percakapan. Mulai kirim pesan!';
            if ($lastMessage) {
                if ($lastMessage->attachment_url && empty($lastMessage->message)) {
                    $lastMessageText = '📷 [Foto Soal]';
                } else {
                    $lastMessageText = $lastMessage->message ?: '📷 [Foto Soal]';
                }
            }

            return [
                'booking_id' => $booking->id,
                'booking_code' => $booking->booking_code,
                'partner_name' => $partnerName,
                'partner_avatar_url' => $partnerAvatar,
                'partner_subtext' => $partnerSubtext,
                'subject_name' => $booking->subject_name,
                'status' => $booking->status,
                'last_message' => $lastMessageText,
                'last_message_at' => $formattedTime,
                'last_message_mine' => $lastMessage && $lastMessage->sender_id === $user->id,
                'has_messages' => (bool) $lastMessage,
                'sort_timestamp' => $sortTimestamp,
                'unread_count' => $unreadCount,
            ];
        })->sortByDesc('sort_timestamp')->values()->all();

        return Inertia::render('Chat/Index', [
            'chats' => $chats,
            'isTutor' => $isTutor,
        ]);
    }

    /**
     * Tampilkan detail ruang obrolan sesi bimbingan tatap muka.
     */
    public function show($bookingId)
    {
        $user = auth()->user();

        $booking = Booking::with(['student.district', 'tutor.user', 'district'])->findOrFail($bookingId);

        $isStudent = $booking->student_id === $user->id;
        $isTutor = $booking->tutor && $booking->tutor->user_id === $user->id;

        if (!$isStudent && !$isTutor && $user->role !== 'ADMIN') {
            abort(403, 'Anda tidak memiliki hak untuk mengakses ruang obrolan sesi ini.');
        }

        // Tandai seluruh pesan yang belum dibaca dari lawan bicara menjadi terbaca (is_read = true)
        ChatMessage::where('booking_id', $bookingId)
            ->where('sender_id', '!=', $user->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        // Partner data
        if ($isStudent) {
            $partnerUser = $booking->tutor?->user;
            $partnerName = $partnerUser ? $partnerUser->name : 'Tentor';
            $partnerAvatar = $partnerUser && $partnerUser->avatar_url ? asset('storage/' . $partnerUser->avatar_url) : null;
            $partnerSubtext = ($booking->tutor?->university ?? 'Tentor Resmi') . ($booking->tutor?->major ? ' • ' . $booking->tutor->major : '');
        } else {
            $partnerUser = $booking->student;
            $partnerName = $partnerUser ? $partnerUser->name : 'Murid';
            $partnerAvatar = $partnerUser && $partnerUser->avatar_url ? asset('storage/' . $partnerUser->avatar_url) : null;
            $partnerSubtext = ($partnerUser?->school_name ?? 'Siswa SMA') . ($partnerUser?->grade ? ' • ' . $partnerUser->grade : '');
        }

        $messages = ChatMessage::where('booking_id', $bookingId)
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(function ($msg) {
                $msg->formatted_time = $msg->created_at ? Carbon::parse($msg->created_at)->format('H:i') : '';
                return $msg;
            });

        return Inertia::render('Chat/Show', [
            'bookingId' => $bookingId,
            'booking' => [
                'id' => $booking->id,
                'booking_code' => $booking->booking_code,
                'subject_name' => $booking->subject_name,
                'scheduled_date' => $booking->scheduled_date ? Carbon::parse($booking->scheduled_date)->format('d M Y') : '',
                'start_time' => substr($booking->start_time, 0, 5),
                'end_time' => substr($booking->end_time, 0, 5),
                'status' => $booking->status,
                'district_name' => $booking->district?->district_name,
            ],
            'messages' => $messages,
            'partnerName' => $partnerName,
            'partnerAvatarUrl' => $partnerAvatar,
            'partnerSubtext' => $partnerSubtext,
            'currentUserId' => $user->id,
        ]);
    }

    /**
     * Kirim pesan baru ke dalam sesi obrolan dan broadcast via Laravel Reverb.
     */
    public function store(Request $request, $bookingId, ChatAttachmentService $attachmentService)
    {
        $request->validate([
            'message' => ['nullable', 'string', 'max:2000', 'required_without:attachment'],
            'attachment' => ['nullable', 'file', 'image', 'mimes:jpeg,png,jpg,webp,gif', 'max:10240', 'required_without:message'],
        ]);

        $user = auth()->user();
        $booking = Booking::with('tutor')->findOrFail($bookingId);

        $isStudent = $booking->student_id === $user->id;
        $isTutor = $booking->tutor && $booking->tutor->user_id === $user->id;

        if (!$isStudent && !$isTutor && $user->role !== 'ADMIN') {
            abort(403, 'Anda tidak memiliki hak untuk mengirim pesan pada sesi ini.');
        }

        $storedPath = null;
        if ($request->hasFile('attachment')) {
            $storedPath = $attachmentService->storeAndCompress($request->file('attachment'), $bookingId);
        }

        $message = ChatMessage::create([
            'booking_id' => $bookingId,
            'sender_id' => $user->id,
            'message' => $request->message ?? '',
            'attachment_url' => $storedPath,
            'is_read' => false,
        ]);

        $message->formatted_time = Carbon::parse($message->created_at)->format('H:i');

        // Siarkan secara instan via Reverb WebSockets
        broadcast(new MessageSent($message))->toOthers();

        return response()->json([
            'status' => 'success',
            'message' => $message,
        ]);
    }
}
