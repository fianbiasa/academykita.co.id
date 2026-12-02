<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Models;

use App\Modules\Shared\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Satu percobaan pengerjaan kuis.
 *
 * @property int $id
 * @property int $attempt_number
 * @property CarbonInterface $started_at
 * @property CarbonInterface|null $submitted_at
 * @property string|null $score
 * @property string|null $max_score
 * @property bool|null $is_passed
 * @property int|null $pending_count
 */
#[Fillable([
    'quiz_id', 'user_id', 'attempt_number', 'started_at', 'submitted_at',
    'score', 'max_score', 'is_passed', 'time_spent_seconds', 'graded_by', 'graded_at',
])]
class QuizAttempt extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'graded_at' => 'datetime',
            'score' => 'decimal:2',
            'max_score' => 'decimal:2',
            'is_passed' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Quiz, $this>
     */
    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function participant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    /**
     * @return HasMany<QuizAnswer, $this>
     */
    public function answers(): HasMany
    {
        return $this->hasMany(QuizAnswer::class);
    }

    public function isSubmitted(): bool
    {
        return $this->submitted_at !== null;
    }

    /**
     * Masih ada soal esai yang menunggu penilaian mentor.
     */
    public function awaitsGrading(): bool
    {
        return $this->isSubmitted()
            && $this->answers()->whereNull('is_correct')->exists();
    }
}
