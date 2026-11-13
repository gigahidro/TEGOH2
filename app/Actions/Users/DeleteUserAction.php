<?php

namespace App\Actions\Users;

use App\Actions\Avatars\DeleteAvatarAction;
use App\Models\AvailabilitySlot;
use App\Models\Booking;
use App\Models\ChatMessage;
use App\Models\Dispute;
use App\Models\Material;
use App\Models\Payout;
use App\Models\Review;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeleteUserAction
{
    public function __construct(
        protected DeleteAvatarAction $deleteAvatarAction
    ) {}

    /**
     * Menghapus user dan relasi datanya secara aman dan bersih.
     *
     * @throws ValidationException
     */
    public function execute(User $user, ?User $currentAdmin = null): void
    {
        // 1. Larang admin menghapus dirinya sendiri
        if ($currentAdmin && $user->id === $currentAdmin->id) {
            throw ValidationException::withMessages([
                'user' => 'Anda tidak dapat menghapus akun Anda sendiri.',
            ]);
        }

        // 2. Cegah penghapusan jika memiliki sesi bimbingan aktif
        if ($user->hasActiveBookings()) {
            throw ValidationException::withMessages([
                'user' => 'User tidak dapat dihapus karena memiliki transaksi bimbingan aktif.',
            ]);
        }

        DB::transaction(function () use ($user) {
            // 3. Hapus token otentikasi Sanctum jika ada
            if (method_exists($user, 'tokens')) {
                $user->tokens()->delete();
            }

            // 4. Hapus file avatar dari storage jika ada
            $this->deleteAvatarAction->execute($user);

            // 5. Hapus pesan chat yang dikirim oleh user
            ChatMessage::where('sender_id', $user->id)->delete();

            // 6. Bersihkan sesi bimbingan siswa non-aktif (beserta pesan chat terkait)
            $studentBookings = Booking::where('student_id', $user->id)->get();
            foreach ($studentBookings as $booking) {
                ChatMessage::where('booking_id', $booking->id)->delete();
                $booking->delete();
            }

            // 7. Bersihkan profil tentor & relasinya jika ada
            $tutorProfile = $user->tutorProfile;
            if ($tutorProfile) {
                $tutorBookings = Booking::where('tutor_id', $tutorProfile->id)->get();
                foreach ($tutorBookings as $booking) {
                    ChatMessage::where('booking_id', $booking->id)->delete();
                    $booking->delete();
                }

                Review::where('tutor_id', $tutorProfile->id)->delete();
                AvailabilitySlot::where('tutor_id', $tutorProfile->id)->delete();
                DB::table('tutor_coverage_areas')->where('tutor_id', $tutorProfile->id)->delete();
                Payout::where('tutor_id', $tutorProfile->id)->delete();

                $tutorProfile->delete();
            }

            // 8. Hapus ulasan dan sanggahan (dispute) yang diajukan oleh user
            Review::where('student_id', $user->id)->delete();
            Dispute::where('raised_by', $user->id)->delete();
            Dispute::where('admin_id', $user->id)->update(['admin_id' => null]);

            // 9. Bersihkan materi pembelajaran yang diunggah jika user adalah admin
            Material::where('uploaded_by', $user->id)->delete();

            // 10. Bersihkan riwayat transaksi dompet
            WalletTransaction::where('user_id', $user->id)->delete();
            WalletTransaction::where('approved_by', $user->id)->update(['approved_by' => null]);

            // 11. Hapus notifikasi terkait user
            DB::table('notifications')
                ->where('notifiable_type', User::class)
                ->where('notifiable_id', $user->id)
                ->delete();

            // 12. Hapus entitas user secara permanen
            $user->delete();
        });
    }
}
