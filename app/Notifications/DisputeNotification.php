<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class DisputeNotification extends Notification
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
            'type' => 'DISPUTE_RAISED',
            'title' => 'Kendala Sesi Dilaporkan (Sengketa)',
            'message' => "Laporan sengketa diajukan untuk pesanan {$this->booking->booking_code}. Dana escrow dibekukan.",
            'action_url' => '/student/booking/' . $this->booking->id,
            'icon' => 'alert-triangle',
            'booking_id' => $this->booking->id,
        ];
    }
}
