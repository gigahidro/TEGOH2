<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
}
