<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TutorProfile extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id', 'university', 'major', 'semester', 'student_card_url', 'bio',
        'hourly_rate', 'verification_status', 'verification_note', 'verified_at',
        'rating_avg', 'total_reviews', 'wallet_balance'
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function availabilitySlots(): HasMany
    {
        return $this->hasMany(AvailabilitySlot::class, 'tutor_id');
    }

    public function payouts(): HasMany
    {
        return $this->hasMany(Payout::class, 'tutor_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'tutor_id');
    }
}
