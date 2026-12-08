<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Subject extends Model
{
    use HasFactory;

    public const DEFAULT_SUBJECTS = [
        'Matematika SMA',
        'Fisika SMA',
        'Kimia SMA',
        'Biologi SMA',
        'Bahasa Inggris SMA',
        'Bahasa Indonesia SMA',
        'Ekonomi SMA',
        'Geografi SMA',
        'Sosiologi SMA',
        'Sejarah SMA',
        'Informatika SMA',
        'Persiapan UTBK/SNBT',
    ];

    protected $fillable = [
        'name',
        'slug',
        'category',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Dapatkan daftar nama mata pelajaran aktif dengan fallback default.
     *
     * @return array<string>
     */
    public static function getActiveSubjectNames(): array
    {
        try {
            $names = static::query()
                ->where('is_active', true)
                ->orderBy('id')
                ->pluck('name')
                ->toArray();

            if (!empty($names)) {
                return $names;
            }
        } catch (\Throwable $e) {
            // Fallback jika tabel belum termigrasi
        }

        return static::DEFAULT_SUBJECTS;
    }

    /**
     * Boot helper untuk auto-generate slug jika belum diisi.
     */
    protected static function booted(): void
    {
        static::creating(function (Subject $subject) {
            if (empty($subject->slug) && !empty($subject->name)) {
                $subject->slug = Str::slug($subject->name);
            }
        });
    }
}
