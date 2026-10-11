<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class BookingPaidNotification extends Notification
{
    use Queueable;

    public function __construct(public Booking $booking)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $scheduledDate = $this->booking->scheduled_date?->format('Y-m-d') ?? $this->booking->scheduled_date;
        $studentName = $this->booking->student?->name ?? 'Murid';
        $subjectName = $this->booking->subject_name;

        return [
            'type' => 'BOOKING_PAID',
            'title' => 'Pesanan Bimbingan Baru!',
            'message' => "Murid {$studentName} telah membayar sesi {$subjectName} ({$scheduledDate}).",
            'action_url' => '/tutor/schedule',
            'icon' => 'calendar',
            'booking_id' => $this->booking->id,
        ];
    }
}
