<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ModuleAttempt extends Model
{
    use HasUuids;

    protected $fillable = [
        'learning_module_id',
        'user_id',
        'assessment_type',
        'score',
        'max_score',
        'percentage',
        'mc_correct',
        'mc_total',
        'short_correct',
        'short_total',
        'is_passed',
        'answers_payload',
        'completed_at',
    ];

    protected $casts = [
        'score' => 'float',
        'max_score' => 'float',
        'percentage' => 'float',
        'mc_correct' => 'integer',
        'mc_total' => 'integer',
        'short_correct' => 'integer',
        'short_total' => 'integer',
        'is_passed' => 'boolean',
        'answers_payload' => 'array',
        'completed_at' => 'datetime',
    ];

    public function module(): BelongsTo
    {
        return $this->belongsTo(LearningModule::class, 'learning_module_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
