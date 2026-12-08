<?php

namespace App\Http\Controllers;

use App\Actions\Bookings\CreateBookingAction;
use App\Actions\Bookings\CheckinBookingAction;
use App\Actions\Bookings\ConfirmBookingAction;
use App\Actions\Bookings\CancelBookingAction;
use App\Actions\Bookings\RequestRescheduleAction;
use App\Actions\Bookings\ApproveRescheduleAction;
use App\Actions\Bookings\RejectRescheduleAction;
use App\Actions\Reviews\CreateReviewAction;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Models\TutorProfile;
use App\Models\WalletTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class BookingController extends Controller
{
    public function create(Request $request, $tutor_id)
    {
        $tutor = DB::table('tutor_profiles')
            ->join('users', 'tutor_profiles.user_id', '=', 'users.id')
            ->select('tutor_profiles.*', 'users.name as tutor_name', 'users.avatar_url', 'users.email as tutor_email', 'users.phone as tutor_phone')
            ->where('tutor_profiles.id', $tutor_id)
            ->where('users.status', 'ACTIVE')
            ->where('tutor_profiles.verification_status', 'APPROVED')
            ->first();

        if (!$tutor) {
            abort(404, 'Tentor tidak ditemukan atau akun sedang dinonaktifkan.');
        }

        $tutor->avatar_full_url = $tutor->avatar_url ? asset('storage/' . $tutor->avatar_url) : null;

        // Decode mata pelajaran tentor
        $subjectsList = is_string($tutor->subjects) ? json_decode($tutor->subjects, true) : ($tutor->subjects ?? []);
        if (is_string($subjectsList)) {
            $subjectsList = json_decode($subjectsList, true) ?? [];
        }
        if (empty($subjectsList) || !is_array($subjectsList)) {
            $subjectsList = [
                'Matematika SMA',
                'Fisika SMA',
                'Kimia SMA',
                'Biologi SMA',
                'Bahasa Inggris SMA',
                'Bahasa Indonesia SMA',
                'Persiapan UTBK/SNBT',
            ];
        }
        $tutor->subjects_list = $subjectsList;

        // Ambil kecamatan yang dicover oleh tentor
        $districts = DB::table('tutor_coverage_areas')
            ->join('coverage_districts', 'tutor_coverage_areas.district_id', '=', 'coverage_districts.id')
            ->where('tutor_coverage_areas.tutor_id', $tutor_id)
            ->where('coverage_districts.is_active', true)
            ->select('coverage_districts.id', 'coverage_districts.district_name', 'coverage_districts.city', 'coverage_districts.province')
            ->orderBy('coverage_districts.district_name')
            ->get();

        // Fallback jika tentor belum atur area coverage
        if ($districts->isEmpty()) {
            $districts = DB::table('coverage_districts')
                ->where('is_active', true)
                ->orderBy('district_name')
                ->get();
        }

        // Ambil jadwal ketersediaan tentor (mingguan)
        $activeSlots = DB::table('availability_slots')
            ->where('tutor_id', $tutor_id)
            ->where('is_active', true)
            ->orderBy('day_of_week')
            ->get();

        // Ambil existing bookings tentor 14 hari ke depan untuk menandai slot terisi
        $existingBookings = DB::table('bookings')
            ->where('tutor_id', $tutor_id)
            ->where('scheduled_date', '>=', now()->toDateString())
            ->where('scheduled_date', '<=', now()->addDays(14)->toDateString())
            ->whereNotIn('status', ['CANCELLED'])
            ->select('id', 'scheduled_date', 'start_time', 'end_time', 'status')
            ->get();

        return Inertia::render('Student/Booking/Create', [
            'tutor' => $tutor,
            'tutorSubjects' => $subjectsList,
            'districts' => $districts,
            'activeSlots' => $activeSlots,
            'existingBookings' => $existingBookings,
            'initialDate' => $request->query('date'),
            'initialTime' => $request->query('time'),
        ]);
    }

    public function store(StoreBookingRequest $request, CreateBookingAction $action)
    {
        $booking = $action->execute($request->validated(), $request->user());

        return redirect()->route('student.booking.show', $booking->id)
            ->with('success', 'Reservasi sesi belajar berhasil dibuat!');
    }

    public function show($id, \App\Services\MidtransService $midtransService)
    {
        $booking = Booking::with(['tutor.user', 'student', 'district', 'transaction', 'review', 'dispute'])
            ->findOrFail($id);

        $user = auth()->user();

        $isStudent = $booking->student_id === $user->id;
        $isTutor = $booking->tutor && $booking->tutor->user_id === $user->id;
        $isAdmin = $user->role === 'ADMIN';

        if (!$isStudent && !$isTutor && !$isAdmin) {
            abort(403, 'Anda tidak memiliki akses ke rincian pesanan ini.');
        }

        // Cek apakah booking sudah melewati batas waktu 60 menit
        $midtransService->checkAndExpireIfNeeded($booking);
        $booking->refresh();

        $snapToken = null;
        if ($isStudent && $booking->status === 'PENDING_PAYMENT') {
            $snapToken = $midtransService->getOrCreateSnapToken($booking);
        }

        $isProduction = (bool) config('services.midtrans.is_production', false);
        $snapRedirectUrl = $snapToken
            ? ($isProduction
                ? "https://app.midtrans.com/snap/v4/redirection/{$snapToken}"
                : "https://app.sandbox.midtrans.com/snap/v4/redirection/{$snapToken}")
            : null;

        $expiresAt = $booking->created_at
            ? $booking->created_at->copy()->addMinutes(60)->toIso8601String()
            : null;

        $invoiceNumber = 'INV/' . ($booking->created_at ? $booking->created_at->format('Ymd') : date('Ymd')) . '/' . $booking->booking_code;

        // Zero-trust: Sembunyikan PIN check-in jika diakses oleh pihak tentor
        if ($isTutor && !$isStudent) {
            $booking->checkin_pin = null;
        }

        $cancellationPreview = null;
        if ($isStudent && in_array($booking->status, ['PENDING_PAYMENT', 'PAID', 'CONFIRMED_BY_TUTOR'])) {
            $cancellationPreview = app(CancelBookingAction::class)->previewStudentCancellation($booking);
        }

        // Ambil jadwal ketersediaan tentor (mingguan) untuk keperluan penjadwalan ulang
        $activeSlots = DB::table('availability_slots')
            ->where('tutor_id', $booking->tutor_id)
            ->where('is_active', true)
            ->orderBy('day_of_week')
            ->get();

        // Ambil existing bookings tentor 14 hari ke depan untuk menandai slot terisi
        $existingBookings = DB::table('bookings')
            ->where('tutor_id', $booking->tutor_id)
            ->where('scheduled_date', '>=', now()->toDateString())
            ->where('scheduled_date', '<=', now()->addDays(14)->toDateString())
            ->whereNotIn('status', ['CANCELLED'])
            ->select('id', 'scheduled_date', 'start_time', 'end_time', 'status')
            ->get();

        $tutorEmergencyUsed = $isTutor
            ? Booking::where('tutor_id', $booking->tutor_id)
                ->where('cancelled_by', 'TUTOR')
                ->where('cancelled_at', '>=', now()->subDays(30))
                ->count()
            : 0;

        $component = ($isTutor && !$isStudent) ? 'Tutor/Booking/Show' : 'Student/Booking/Show';

        return Inertia::render($component, [
            'booking' => $booking,
            'isTutor' => $isTutor,
            'snapToken' => $snapToken,
            'snapRedirectUrl' => $snapRedirectUrl,
            'expiresAt' => $expiresAt,
            'invoiceNumber' => $invoiceNumber,
            'cancellationPreview' => $cancellationPreview,
            'studentWalletBalance' => $isStudent ? (float) ($user->wallet_balance ?? 0) : 0,
            'tutorEmergencyQuota' => [
                'limit' => 1,
                'used' => $tutorEmergencyUsed,
                'remaining' => max(0, 1 - $tutorEmergencyUsed),
            ],
            'midtransClientKey' => config('services.midtrans.client_key'),
            'midtransIsProduction' => $isProduction,
            'activeSlots' => $activeSlots,
            'existingBookings' => $existingBookings,
        ]);
    }

    public function checkPaymentStatus($id, \App\Services\MidtransService $midtransService)
    {
        $booking = Booking::with(['transaction'])->findOrFail($id);
        $user = auth()->user();

        $isStudent = $booking->student_id === $user->id;
        $isTutor = $booking->tutor && $booking->tutor->user_id === $user->id;
        $isAdmin = $user->role === 'ADMIN';

        if (!$isStudent && !$isTutor && !$isAdmin) {
            abort(403, 'Akses tidak sah.');
        }

        if ($booking->status === 'PAID' || $booking->status === 'COMPLETED') {
            return response()->json([
                'status' => $booking->status,
                'message' => 'Pembayaran telah lunas dan diamankan di Escrow TEGOH.',
                'booking' => $booking,
            ]);
        }

        // Cek kedaluwarsa 60 menit terlebih dahulu
        if ($midtransService->checkAndExpireIfNeeded($booking)) {
            return response()->json([
                'status' => 'CANCELLED',
                'message' => 'Batas waktu pembayaran (60 menit) telah habis. Pesanan telah dibatalkan.',
                'booking' => $booking,
            ]);
        }

        $result = $midtransService->checkStatusFromMidtrans($booking);
        $booking->refresh();

        return response()->json([
            'status' => $booking->status,
            'message' => $result['message'],
            'booking' => $booking,
        ]);
    }

    public function cancel(Request $request, $id, CancelBookingAction $action)
    {
        $booking = Booking::with(['transaction', 'tutor'])->findOrFail($id);
        $user = auth()->user();

        $result = $action->cancelByStudent($booking, $user, $request->input('reason'));

        return redirect()->route('student.booking.show', $booking->id)
            ->with('success', $result['message']);
    }

    public function tutorCancel(Request $request, $id, CancelBookingAction $action)
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ], [
            'reason.required' => 'Pilih atau tuliskan alasan pembatalan darurat Anda.',
        ]);

        $booking = Booking::with(['transaction', 'student'])->findOrFail($id);
        $user = auth()->user();

        $result = $action->cancelByTutor($booking, $user, $validated['reason']);

        if (!empty($result['warning'])) {
            session()->flash('warning', $result['warning']);
        }

        return back()->with('success', $result['message']);
    }

    public function cancelPreview($id, CancelBookingAction $action)
    {
        $booking = Booking::findOrFail($id);
        $user = auth()->user();

        if ($booking->student_id !== $user->id && $user->role !== 'ADMIN') {
            abort(403, 'Akses tidak sah.');
        }

        return response()->json($action->previewStudentCancellation($booking));
    }

    public function payWithWallet(Request $request, $id)
    {
        $booking = Booking::with(['transaction', 'student'])->findOrFail($id);
        $user = auth()->user();

        if ($booking->student_id !== $user->id) {
            abort(403, 'Akses tidak sah.');
        }

        if ($booking->status !== 'PENDING_PAYMENT') {
            return back()->with('error', 'Pesanan ini sudah tidak berstatus menunggu pembayaran.');
        }

        $totalAmount = (float) $booking->total_amount;
        $walletBalance = (float) ($user->wallet_balance ?? 0);

        if ($walletBalance < $totalAmount) {
            return back()->with('error', 'Saldo dompet Anda (Rp ' . number_format($walletBalance, 0, ',', '.') . ') tidak mencukupi untuk pembayaran sebesar Rp ' . number_format($totalAmount, 0, ',', '.') . '.');
        }

        DB::transaction(function () use ($booking, $user, $totalAmount) {
            $user->decrement('wallet_balance', $totalAmount);

            $booking->update([
                'status' => 'PAID',
            ]);

            if ($booking->transaction) {
                $booking->transaction->update([
                    'payment_method' => 'WALLET',
                    'payment_status' => 'SETTLED',
                    'escrow_status' => 'HELD',
                    'paid_at' => now(),
                ]);
            }

            WalletTransaction::create([
                'user_id' => $user->id,
                'type' => 'BOOKING_PAYMENT',
                'amount' => $totalAmount,
                'status' => 'COMPLETED',
                'payment_method' => 'WALLET',
                'reference_id' => (string) $booking->id,
                'description' => 'Pembayaran Sesi Bimbingan #' . $booking->booking_code . ' (' . ($booking->subject_name ?? 'Belajar') . ')',
            ]);
        });

        return redirect()->route('student.booking.show', $booking->id)
            ->with('success', 'Pembayaran bimbingan berhasil diselesaikan menggunakan Saldo Dompet TEGOH! Dana Anda kini aman di Escrow.');
    }

    public function getSnapToken($id, \App\Services\MidtransService $midtransService)
    {
        $booking = Booking::with(['student', 'transaction'])->findOrFail($id);
        $user = auth()->user();

        if ($booking->student_id !== $user->id) {
            abort(403, 'Akses tidak sah.');
        }

        $snapToken = $midtransService->getOrCreateSnapToken($booking);
        $isProduction = (bool) config('services.midtrans.is_production', false);
        $redirectUrl = $snapToken
            ? ($isProduction
                ? "https://app.midtrans.com/snap/v4/redirection/{$snapToken}"
                : "https://app.sandbox.midtrans.com/snap/v4/redirection/{$snapToken}")
            : null;

        return response()->json([
            'snap_token' => $snapToken,
            'redirect_url' => $redirectUrl,
            'client_key' => config('services.midtrans.client_key'),
            'is_production' => $isProduction,
        ]);
    }

    public function checkin(Request $request, $id, CheckinBookingAction $action)
    {
        $booking = Booking::with('tutor')->findOrFail($id);
        $action->execute($booking, $request->user());

        return back()->with('success', 'Berhasil melakukan check-in sesi belajar!');
    }

    public function confirm(Request $request, $id, ConfirmBookingAction $action)
    {
        $booking = Booking::with(['tutor', 'transaction'])->findOrFail($id);
        $pin = $request->input('pin');

        $action->execute($booking, $request->user(), $pin);

        return back()->with('success', 'Konfirmasi sesi belajar berhasil dicatat!');
    }

    public function review(Request $request, $id, CreateReviewAction $action)
    {
        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $booking = Booking::with('tutor')->findOrFail($id);
        $action->execute($booking, $request->user(), $validated);

        return back()->with('success', 'Terima kasih atas ulasan dan rating Anda!');
    }

    public function dispute(Request $request, $id)
    {
        $validated = $request->validate([
            'category' => ['required', 'string', 'max:255'],
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        $booking = Booking::with(['dispute', 'transaction'])->findOrFail($id);
        $user = $request->user();

        $isStudent = $booking->student_id === $user->id;
        $isTutor = $booking->tutor && $booking->tutor->user_id === $user->id;
        $isAdmin = $user->role === 'ADMIN';

        if (!$isStudent && !$isTutor && !$isAdmin) {
            abort(403, 'Akses tidak sah.');
        }

        if ($booking->dispute) {
            return back()->with('error', 'Sengketa untuk pesanan ini sudah pernah diajukan.');
        }

        $eligibleStatuses = ['PAID', 'CONFIRMED_BY_TUTOR', 'IN_PROGRESS', 'COMPLETED'];
        if (!in_array($booking->status, $eligibleStatuses)) {
            return back()->with('error', 'Status pesanan tidak memenuhi syarat untuk pengajuan sengketa.');
        }

        DB::transaction(function () use ($booking, $user, $validated) {
            \App\Models\Dispute::create([
                'booking_id' => $booking->id,
                'raised_by' => $user->id,
                'reason' => "[{$validated['category']}] " . $validated['reason'],
                'status' => 'OPEN',
            ]);

            $booking->update([
                'status' => 'DISPUTED',
            ]);

            if ($booking->transaction) {
                $booking->transaction->update([
                    'escrow_status' => 'HELD',
                ]);
            }
        });

        return back()->with('success', 'Laporan sengketa berhasil diajukan. Dana escrow telah dibekukan sementara hingga ditinjau oleh Admin.');
    }

    public function mockPay($id)
    {
        $booking = Booking::with(['transaction', 'tutor.user', 'student'])->findOrFail($id);
        $user = auth()->user();

        if ($booking->student_id !== $user->id) {
            abort(403);
        }

        if ($booking->status === 'PENDING_PAYMENT') {
            app(\App\Services\MidtransService::class)->markAsPaid($booking, $booking->transaction, 'MOCK');
        }

        return redirect()->route('student.booking.show', $booking->id)
            ->with('success', 'Pembayaran berhasil disimulasikan!');
    }

    public function requestReschedule(Request $request, $id, RequestRescheduleAction $action)
    {
        $validated = $request->validate([
            'proposed_date' => ['required', 'date'],
            'proposed_start_time' => ['required', 'string'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ], [
            'proposed_date.required' => 'Tanggal jadwal baru wajib diisi.',
            'proposed_date.date' => 'Format tanggal tidak valid.',
            'proposed_start_time.required' => 'Jam mulai jadwal baru wajib diisi.',
            'reason.max' => 'Alasan maksimal 1000 karakter.',
        ]);

        $booking = Booking::with('tutor')->findOrFail($id);
        $action->execute($booking, $request->user(), $validated);

        return back()->with('success', 'Pengajuan jadwal ulang berhasil dikirim dan menunggu persetujuan.');
    }

    public function approveReschedule(Request $request, $id, ApproveRescheduleAction $action)
    {
        $booking = Booking::with(['tutor', 'transaction'])->findOrFail($id);
        $action->execute($booking, $request->user());

        return back()->with('success', 'Jadwal ulang berhasil disetujui. Jadwal bimbingan telah diperbarui.');
    }

    public function rejectReschedule(Request $request, $id, RejectRescheduleAction $action)
    {
        $booking = Booking::with('tutor')->findOrFail($id);
        $action->execute($booking, $request->user());

        return back()->with('success', 'Pengajuan jadwal ulang telah ditolak.');
    }
}
