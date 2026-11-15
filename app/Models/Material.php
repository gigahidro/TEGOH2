<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Material extends Model
{
    use HasUuids;

    protected $fillable = [
        'uploaded_by', 'subject_name', 'title', 'category', 'education_level',
        'description', 'external_url', 'storage_key', 'file_type', 'file_size_kb', 'download_count'
    ];

    protected $appends = ['file_url'];

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getFileUrlAttribute(): ?string
    {
        if (!empty($this->external_url)) {
            return $this->external_url;
        }

        if (empty($this->storage_key)) {
            return null;
        }

        $disk = config('filesystems.default');
        if ($disk === 'r2') {
            $baseUrl = config('filesystems.disks.r2.url');
            if ($baseUrl) {
                return rtrim($baseUrl, '/') . '/' . ltrim($this->storage_key, '/');
            }
        }
        return Storage::disk($disk)->url($this->storage_key);
    }
}
