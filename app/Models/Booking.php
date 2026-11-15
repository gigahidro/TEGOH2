<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    use HasUuids;

    protected $fillable = [
        'booking_code',
        'student_id',
        'tutor_id',
        'district_id',
        'subject_name',
        'learning_address',
        'latitude',
        'longitude',
        'gmaps_link',
        'address_notes',
        'scheduled_date',
        'start_time',
        'end_time',
        'total_hours',
        'total_amount',
        'platform_fee',
        'tutor_earnings',
        'status',
        'cancelled_by',
        'cancellation_reason',
        'cancellation_fee',
        'refund_amount',
        'cancelled_at',
        'checkin_pin',
        'checked_in_at',
        'student_confirmed_at',
        'tutor_confirmed_at',
        'reschedule_status',
        'reschedule_requested_by',
        'reschedule_reason',
        'reschedule_proposed_date',
        'reschedule_proposed_start_time',
        'reschedule_proposed_end_time',
        'reschedule_requested_at',
        'reschedule_responded_at',
    ];

    protected $casts = [
        'scheduled_date' => 'date',
        'latitude' => 'float',
        'longitude' => 'float',
        'total_hours' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'platform_fee' => 'decimal:2',
        'tutor_earnings' => 'decimal:2',
        'cancellation_fee' => 'decimal:2',
        'refund_amount' => 'decimal:2',
        'cancelled_at' => 'datetime',
        'checked_in_at' => 'datetime',
        'student_confirmed_at' => 'datetime',
        'tutor_confirmed_at' => 'datetime',
        'reschedule_proposed_date' => 'date',
        'reschedule_requested_at' => 'datetime',
        'reschedule_responded_at' => 'datetime',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function tutor(): BelongsTo
    {
        return $this->belongsTo(TutorProfile::class, 'tutor_id');
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(CoverageDistrict::class, 'district_id');
    }

    public function transaction(): HasOne
    {
        return $this->hasOne(Transaction::class, 'booking_id');
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class, 'booking_id');
    }

    public function dispute(): HasOne
    {
        return $this->hasOne(Dispute::class, 'booking_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class, 'booking_id');
    }
}
