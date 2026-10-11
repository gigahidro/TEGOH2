<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class BookingConfirmedNotification extends Notification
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
        return [
            'type' => 'BOOKING_CONFIRMED',
            'title' => 'Sesi Bimbingan Dikonfirmasi!',
            'message' => "Sesi {$this->booking->subject_name} telah dikonfirmasi. Siap untuk bimbingan tatap muka!",
            'action_url' => '/student/booking/' . $this->booking->id,
            'icon' => 'check-circle',
            'booking_id' => $this->booking->id,
        ];
    }
}
