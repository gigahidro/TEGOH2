<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Material extends Model
{
    use HasUuids;

    protected $fillable = [
        'uploaded_by', 'subject_name', 'title', 'category', 'education_level',
        'description', 'storage_key', 'file_type', 'file_size_kb', 'download_count'
    ];
}
