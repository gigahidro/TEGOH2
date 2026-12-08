<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LearningModule extends Model
{
    use HasUuids;

    protected $fillable = [
        'slug',
        'title',
        'subject_name',
        'grade_level',
        'element_name',
        'learning_model',
        'duration_label',
        'summary',
        'capaian_pembelajaran',
        'objectives',
        'lesson_plan',
        'materials_content',
        'game_type',
        'game_config',
        'passing_score',
        'is_published',
    ];

    protected $casts = [
        'objectives' => 'array',
        'lesson_plan' => 'array',
        'materials_content' => 'array',
        'game_config' => 'array',
        'passing_score' => 'integer',
        'is_published' => 'boolean',
    ];

    public function questions(): HasMany
    {
        return $this->hasMany(ModuleQuestion::class, 'learning_module_id')->orderBy('sort_order');
    }

    public function userProgress(): HasMany
    {
        return $this->hasMany(ModuleUserProgress::class, 'learning_module_id');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(ModuleAttempt::class, 'learning_module_id')->orderByDesc('created_at');
    }
}
