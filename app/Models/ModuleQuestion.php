<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ModuleQuestion extends Model
{
    use HasUuids;

    protected $fillable = [
        'learning_module_id',
        'assessment_type',
        'question_type',
        'tp_code',
        'question_text',
        'options',
        'accepted_answers',
        'display_answer',
        'explanation',
        'points',
        'sort_order',
    ];

    protected $casts = [
        'options' => 'array',
        'accepted_answers' => 'array',
        'points' => 'float',
        'sort_order' => 'integer',
    ];

    public function module(): BelongsTo
    {
        return $this->belongsTo(LearningModule::class, 'learning_module_id');
    }

    /**
     * Memeriksa apakah jawaban pengguna sesuai dengan kunci jawaban soal.
     */
    public function isCorrectAnswer(mixed $userAnswer): bool
    {
        if ($userAnswer === null || $userAnswer === '') {
            return false;
        }

        $accepted = $this->accepted_answers ?? [];

        if ($this->question_type === 'MULTIPLE_CHOICE') {
            if (!is_numeric($userAnswer)) {
                return false;
            }
            return in_array((int) $userAnswer, array_map('intval', $accepted), true);
        }

        $normalized = self::normalizeShortText((string) $userAnswer);
        if ($normalized === '') {
            return false;
        }

        foreach ($accepted as $candidate) {
            if ($normalized === self::normalizeShortText((string) $candidate)) {
                return true;
            }
        }

        return false;
    }

    public static function normalizeShortText(string $value): string
    {
        $trimmed = trim(mb_strtolower($value));
        return (string) preg_replace('/\s+/', ' ', $trimmed);
    }
}
