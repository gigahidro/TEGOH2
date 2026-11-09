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
use Illuminate\Support\Facades\Storage;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;

#[Fillable(['name', 'email', 'password', 'phone', 'avatar_url', 'role', 'status', 'google_id', 'district_id', 'address', 'school_name', 'grade', 'wallet_balance'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasUuids, HasApiTokens;

    protected $appends = ['avatar_full_url'];

    protected $casts = [
        'wallet_balance' => 'decimal:2',
    ];

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->role === 'ADMIN';
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(CoverageDistrict::class, 'district_id');
    }

    public function tutorProfile(): HasOne
    {
        return $this->hasOne(TutorProfile::class, 'user_id');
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
                $disk = config('filesystems.default', 'public');
                if (in_array($disk, ['r2', 's3'])) {
                    return Storage::disk($disk)->url($this->avatar_url) . '?v=' . ($this->updated_at ? $this->updated_at->timestamp : time());
                }
                return asset('storage/' . $this->avatar_url) . '?v=' . ($this->updated_at ? $this->updated_at->timestamp : time());
            }
        );
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
