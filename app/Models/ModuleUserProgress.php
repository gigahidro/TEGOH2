<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ModuleUserProgress extends Model
{
    use HasUuids;

    protected $table = 'module_user_progress';

    protected $fillable = [
        'learning_module_id',
        'user_id',
        'explored_gates',
        'completed_missions',
        'best_score',
        'is_passed',
        'last_accessed_at',
    ];

    protected $casts = [
        'explored_gates' => 'array',
        'completed_missions' => 'array',
        'best_score' => 'float',
        'is_passed' => 'boolean',
        'last_accessed_at' => 'datetime',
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
