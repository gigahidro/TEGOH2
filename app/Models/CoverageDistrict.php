<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CoverageDistrict extends Model
{
    protected $fillable = [
        'province',
        'city',
        'district_name',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}
