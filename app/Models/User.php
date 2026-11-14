<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

#[Fillable(['name', 'email', 'password', 'phone', 'avatar_url', 'role', 'status', 'google_id', 'district_id', 'address', 'school_name', 'grade', 'wallet_balance', 'last_seen_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasUuids, HasApiTokens;

    protected $appends = ['avatar_full_url'];

    public function getAvatarFullUrlAttribute(): ?string
    {
        if (!$this->avatar_url) {
            return null;
        }

        if (str_starts_with($this->avatar_url, 'http://') || str_starts_with($this->avatar_url, 'https://')) {
            return $this->avatar_url;
        }

        return asset('storage/' . ltrim($this->avatar_url, '/'));
    }

    protected $casts = [
        'wallet_balance' => 'decimal:2',
    ];

    public function district(): BelongsTo
    {
        return $this->belongsTo(CoverageDistrict::class, 'district_id');
    }

    public function tutorProfile(): HasOne
    {
        return $this->hasOne(TutorProfile::class, 'user_id');
    }

    public function walletTransactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class, 'user_id')->orderBy('created_at', 'desc');
    }

    public function studentBookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'student_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'student_id');
    }

    public function chatMessages(): HasMany
    {
        return $this->hasMany(ChatMessage::class, 'sender_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'student_id');
    }

    /**
     * Memeriksa apakah user memiliki sesi bimbingan aktif yang sedang berjalan.
     */
    public function hasActiveBookings(): bool
    {
        $hasActiveStudent = Booking::where('student_id', $this->id)
            ->whereNotIn('status', ['COMPLETED', 'CANCELLED', 'REFUNDED'])
            ->exists();

        if ($hasActiveStudent) {
            return true;
        }

        $tutorProfile = $this->relationLoaded('tutorProfile') ? $this->tutorProfile : $this->tutorProfile()->first();
        if ($tutorProfile) {
            $hasActiveTutor = Booking::where('tutor_id', $tutorProfile->id)
                ->whereNotIn('status', ['COMPLETED', 'CANCELLED', 'REFUNDED'])
                ->exists();

            if ($hasActiveTutor) {
                return true;
            }
        }

        return false;
    }

    protected function avatarFullUrl(): Attribute
    {
        return Attribute::make(
            get: function () {
                if (!$this->avatar_url) {
                    return null;
                }
                if (str_starts_with($this->avatar_url, 'http://') || str_starts_with($this->avatar_url, 'https://')) {
                    return $this->avatar_url;
                }
                return asset('storage/' . $this->avatar_url) . '?v=' . ($this->updated_at ? $this->updated_at->timestamp : time());
            }
        );
    }

    /**
     * Memeriksa apakah user sedang online (aktif dalam 3 menit terakhir).
     */
    public function isOnline(): bool
    {
        if (Cache::has('user-online-' . $this->id)) {
            return true;
        }

        if ($this->last_seen_at && $this->last_seen_at->gt(now()->subMinutes(3))) {
            return true;
        }

        return false;
    }

    /**
     * Keterangan teks waktu aktif terakhir (misal: "Online", "Aktif 5 mnt lalu", "Aktif pukul 14:30", dsb.)
     */
    public function getLastSeenTextAttribute(): string
    {
        if ($this->isOnline()) {
            return 'Online';
        }

        if (!$this->last_seen_at) {
            return 'Offline';
        }

        $diffMinutes = (int) $this->last_seen_at->diffInMinutes();
        if ($diffMinutes < 1) {
            return 'Baru saja aktif';
        }
        if ($diffMinutes < 60) {
            return "Aktif {$diffMinutes} mnt lalu";
        }

        $diffHours = (int) $this->last_seen_at->diffInHours();
        if ($diffHours < 24 && $this->last_seen_at->isToday()) {
            return 'Aktif pukul ' . $this->last_seen_at->format('H:i');
        }

        if ($this->last_seen_at->isYesterday()) {
            return 'Aktif kemarin ' . $this->last_seen_at->format('H:i');
        }

        return 'Aktif ' . $this->last_seen_at->format('d M');
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
