<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use App\Models\ChatMessage;

class MessageSent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $chatMessage;

    /**
     * Create a new event instance.
     */
    public function __construct(ChatMessage $chatMessage)
    {
        $this->chatMessage = $chatMessage;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        $channels = [
            new PrivateChannel('chat.' . $this->chatMessage->booking_id),
        ];

        // Siarkan juga ke seluruh booking terkait antara siswa dan tentor ini
        $booking = $this->chatMessage->booking ?? \App\Models\Booking::find($this->chatMessage->booking_id);
        if ($booking) {
            $otherBookingIds = \App\Models\Booking::where('student_id', $booking->student_id)
                ->where('tutor_id', $booking->tutor_id)
                ->where('id', '!=', $booking->id)
                ->pluck('id');

            foreach ($otherBookingIds as $otherId) {
                $channels[] = new PrivateChannel('chat.' . $otherId);
            }
        }

        return $channels;
    }
}
