<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class ChatMessage extends Model
{
    use HasUuids;

    protected $fillable = [
        'booking_id', 'sender_id', 'message', 'attachment_url', 'is_read'
    ];

    protected $appends = ['formatted_time'];

    public function getFormattedTimeAttribute()
    {
        return $this->created_at ? Carbon::parse($this->created_at)->format('H:i') : '';
    }

    public function getAttachmentUrlAttribute($value)
    {
        if (!$value) return null;
        if (str_starts_with($value, 'http://') || str_starts_with($value, 'https://')) {
            return $value;
        }
        $disk = config('filesystems.chat_attachments_disk', 'public');
        return Storage::disk($disk)->url($value);
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }
}
