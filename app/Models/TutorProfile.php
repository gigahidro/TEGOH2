<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\URL;

class TutorProfile extends Model
{
    use HasUuids;

    /** Dokumen pribadi: hanya dikirim secara eksplisit ke admin dan pemilik profil. */
    protected $hidden = ['cv_url', 'student_card_url'];

    protected $fillable = [
        'user_id', 'university', 'major', 'semester', 'student_card_url', 'cv_url', 'bio',
        'subjects', 'hourly_rate', 'verification_status', 'verification_note', 'verified_at',
        'rating_avg', 'total_reviews', 'wallet_balance'
    ];

    /** Tautan CV bertanda tangan yang berlaku satu jam. */
    public function getCvFullUrlAttribute(): ?string
    {
        if (!$this->cv_url) {
            return null;
        }

        if (str_starts_with($this->cv_url, 'http://') || str_starts_with($this->cv_url, 'https://')) {
            return $this->cv_url;
        }

        // Tanda tangan relatif agar tetap sah saat dialihkan antarportal (tegoh.id ke murid.tegoh.id)
        return url(URL::temporarySignedRoute('tutor.cv', now()->addHour(), ['tutorProfile' => $this->id], absolute: false));
    }

    protected $casts = [
        'subjects' => 'array',
        'verified_at' => 'datetime',
        'hourly_rate' => 'decimal:2',
        'rating_avg' => 'decimal:2',
        'wallet_balance' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function coverageDistricts(): BelongsToMany
    {
        return $this->belongsToMany(CoverageDistrict::class, 'tutor_coverage_areas', 'tutor_id', 'district_id');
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
