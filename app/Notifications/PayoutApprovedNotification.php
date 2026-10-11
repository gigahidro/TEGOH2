<?php

namespace App\Notifications;

use App\Models\Payout;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class PayoutApprovedNotification extends Notification
{
    use Queueable;

    public function __construct(public Payout $payout)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $formattedAmount = number_format($this->payout->amount, 0, ',', '.');
        return [
            'type' => 'PAYOUT_PROCESSED',
            'title' => 'Pencairan Saldo Diproses!',
            'message' => "Penarikan saldo sebesar Rp" . $formattedAmount . " telah berhasil diproses.",
            'action_url' => '/tutor/payouts',
            'icon' => 'wallet',
            'payout_id' => $this->payout->id,
        ];
    }
}
