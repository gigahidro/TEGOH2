<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payout extends Model
{
    use HasUuids;

    protected $fillable = [
        'tutor_id',
        'amount',
        'bank_name',
        'bank_account_number',
        'bank_account_name',
        'status',
        'rejection_note',
        'proof_url',
        'reference_number',
        'requested_at',
        'processed_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'requested_at' => 'datetime',
        'processed_at' => 'datetime',
    ];

    protected $appends = [
        'proof_full_url',
    ];

    public function tutor(): BelongsTo
    {
        return $this->belongsTo(TutorProfile::class, 'tutor_id');
    }

    protected function proofFullUrl(): Attribute
    {
        return Attribute::make(
            get: function () {
                if (!$this->proof_url) {
                    return null;
                }
                if (str_starts_with($this->proof_url, 'http://') || str_starts_with($this->proof_url, 'https://')) {
                    return $this->proof_url;
                }
                return asset('storage/' . $this->proof_url);
            }
        );
    }
}
