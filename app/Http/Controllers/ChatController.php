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
use Illuminate\Support\Facades\Cache;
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
            $bookings = Booking::where('tutor_id', $tutorProfile->id)
                ->with(['student.district'])
                ->orderBy('created_at', 'desc')
                ->get();

            // Opsi 2: Kelompokkan per lawan bicara (Murid)
            $grouped = $bookings->groupBy('student_id');
        } else {
            $bookings = Booking::where('student_id', $user->id)
                ->with(['tutor.user'])
                ->orderBy('created_at', 'desc')
                ->get();

            // Opsi 2: Kelompokkan per lawan bicara (Tentor)
            $grouped = $bookings->groupBy('tutor_id');
        }

        $activeStatuses = ['IN_PROGRESS', 'CHECKED_IN', 'CONFIRMED', 'PAID', 'PENDING_CONFIRMATION', 'PENDING_PAYMENT'];

        $chats = $grouped->map(function ($partnerBookings) use ($user, $isTutor, $activeStatuses) {
            $bookingIds = $partnerBookings->pluck('id')->all();

            // 1. Tentukan primary booking yang menjadi target ruang obrolan
            // Prioritas 1: Sesi aktif yang jadwalnya terdekat
            $primaryBooking = $partnerBookings
                ->filter(fn ($b) => in_array($b->status, $activeStatuses))
                ->sortBy('scheduled_date')
                ->first();

            // Prioritas 2: Jika tidak ada sesi aktif, pilih sesi non-cancelled paling baru
            if (!$primaryBooking) {
                $primaryBooking = $partnerBookings
                    ->filter(fn ($b) => $b->status !== 'CANCELLED')
                    ->sortByDesc('created_at')
                    ->first();
            }

            // Prioritas 3: Fallback ke booking paling baru apapun statusnya
            if (!$primaryBooking) {
                $primaryBooking = $partnerBookings->sortByDesc('created_at')->first();
            }

            // Partner info
            if ($isTutor) {
                $partner = $primaryBooking->student;
                $partnerName = $partner ? $partner->name : 'Murid';
                $partnerAvatar = $partner && $partner->avatar_url ? asset('storage/' . $partner->avatar_url) : null;
                $partnerSubtext = ($partner?->school_name ?? 'Siswa SMA') . ($partner?->grade ? ' • ' . $partner->grade : '');
            } else {
                $partner = $primaryBooking->tutor?->user;
                $partnerName = $partner ? $partner->name : 'Tentor';
                $partnerAvatar = $partner && $partner->avatar_url ? asset('storage/' . $partner->avatar_url) : null;
                $partnerSubtext = ($primaryBooking->tutor?->university ?? 'Tentor Resmi') . ($primaryBooking->tutor?->major ? ' • ' . $primaryBooking->tutor->major : '');
            }

            // Pesan Terakhir di seluruh booking dengan partner ini
            $lastMessage = ChatMessage::whereIn('booking_id', $bookingIds)
                ->orderBy('created_at', 'desc')
                ->first();

            // Hitung unread messages dari lawan bicara di seluruh booking dengan partner ini
            $unreadCount = ChatMessage::whereIn('booking_id', $bookingIds)
                ->where('sender_id', '!=', $user->id)
                ->where('is_read', false)
                ->count();

            // Format Waktu Pesan Terakhir
            $formattedTime = '';
            $sortTimestamp = $primaryBooking->created_at ? $primaryBooking->created_at->timestamp : 0;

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
            } elseif ($primaryBooking->scheduled_date) {
                $formattedTime = Carbon::parse($primaryBooking->scheduled_date)->format('d M');
            }

            $lastMessageText = 'Belum ada percakapan. Mulai kirim pesan!';
            if ($lastMessage) {
                if ($lastMessage->attachment_url && empty($lastMessage->message)) {
                    $lastMessageText = '📷 [Foto Soal]';
                } else {
                    $lastMessageText = $lastMessage->message ?: '📷 [Foto Soal]';
                }
            }

            $activeSessionsCount = $partnerBookings
                ->filter(fn ($b) => !in_array($b->status, ['CANCELLED', 'COMPLETED']))
                ->count();

            $relevantStatus = in_array($primaryBooking->status, ['PAID', 'IN_PROGRESS', 'CHECKED_IN', 'PENDING_PAYMENT', 'CONFIRMED'])
                ? $primaryBooking->status
                : null;

            return [
                'booking_id' => $primaryBooking->id,
                'booking_code' => $primaryBooking->booking_code,
                'partner_name' => $partnerName,
                'partner_avatar_url' => $partnerAvatar,
                'partner_subtext' => $partnerSubtext,
                'is_online' => $partner ? $partner->isOnline() : false,
                'last_seen' => $partner ? $partner->last_seen_text : 'Offline',
                'subject_name' => $primaryBooking->subject_name,
                'status' => $relevantStatus,
                'total_sessions' => $activeSessionsCount,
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

        // Ambil seluruh riwayat booking antara siswa dan tentor ini untuk continuous conversation thread
        $relatedBookings = Booking::where('student_id', $booking->student_id)
            ->where('tutor_id', $booking->tutor_id)
            ->orderBy('scheduled_date', 'desc')
            ->get();

        $relatedBookingIds = $relatedBookings->pluck('id')->all();

        // Tandai seluruh pesan yang belum dibaca dari lawan bicara menjadi terbaca (is_read = true)
        ChatMessage::whereIn('booking_id', $relatedBookingIds)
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

        // Muat seluruh pesan secara berurutan waktu (chronological order)
        $messages = ChatMessage::whereIn('booking_id', $relatedBookingIds)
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
                'learning_address' => $booking->learning_address,
                'address_notes' => $booking->address_notes,
                'gmaps_link' => $booking->gmaps_link ?: ($booking->latitude && $booking->longitude ? "https://maps.google.com/?q={$booking->latitude},{$booking->longitude}" : null),
            ],
            'sessions' => $relatedBookings
                ->filter(fn ($b) => !in_array($b->status, ['CANCELLED', 'COMPLETED']))
                ->map(function ($b) use ($bookingId) {
                    return [
                        'id' => $b->id,
                        'booking_code' => $b->booking_code,
                        'subject_name' => $b->subject_name,
                        'scheduled_date' => $b->scheduled_date ? Carbon::parse($b->scheduled_date)->format('d M') : '',
                        'status' => $b->status,
                        'is_current' => $b->id === $bookingId,
                    ];
                })->values()->all(),
            'totalSessions' => $relatedBookings->count(),
            'messages' => $messages,
            'partnerName' => $partnerName,
            'partnerAvatarUrl' => $partnerAvatar,
            'partnerSubtext' => $partnerSubtext,
            'partnerIsOnline' => $partnerUser ? $partnerUser->isOnline() : false,
            'partnerLastSeen' => $partnerUser ? $partnerUser->last_seen_text : 'Offline',
            'currentUserId' => (string) $user->id,
            'isTutor' => (bool) $isTutor,
        ]);
    }

    /**
     * Endpoint heartbeat ping untuk mempertahankan status online saat pengguna aktif di web.
     */
    public function ping(Request $request)
    {
        $user = $request->user();
        if ($user) {
            Cache::put('user-online-' . $user->id, true, now()->addMinutes(3));
            $now = now();
            if (!$user->last_seen_at || $now->diffInSeconds($user->last_seen_at) >= 60) {
                User::where('id', $user->id)->update(['last_seen_at' => $now]);
            }
        }

        return response()->json(['status' => 'ok', 'online' => true]);
    }

    /**
     * Endpoint status online / last seen lawan bicara dalam roomchat secara real-time.
     */
    public function partnerStatus(Request $request, $bookingId)
    {
        $user = $request->user();
        $booking = Booking::with(['tutor.user', 'student'])->find($bookingId);
        if (!$booking) {
            return response()->json(['is_online' => false, 'last_seen' => 'Offline'], 404);
        }

        $isStudent = $user->role === 'STUDENT';
        $partnerUser = $isStudent ? $booking->tutor?->user : $booking->student;

        if (!$partnerUser) {
            return response()->json(['is_online' => false, 'last_seen' => 'Offline']);
        }

        return response()->json([
            'is_online' => $partnerUser->isOnline(),
            'last_seen' => $partnerUser->last_seen_text,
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
