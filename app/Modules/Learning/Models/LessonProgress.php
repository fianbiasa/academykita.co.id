<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Models;

use App\Modules\Learning\Enums\LessonProgressStatus;
use App\Modules\Shared\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Kemajuan seorang peserta pada satu pelajaran.
 *
 * @property int $id
 * @property LessonProgressStatus $status
 * @property int $seconds_watched
 * @property int $last_position_seconds
 * @property CarbonInterface|null $completed_at
 */
#[Fillable([
    'user_id', 'lesson_id', 'course_enrollment_id', 'status',
    'seconds_watched', 'last_position_seconds', 'completed_at',
])]
class LessonProgress extends Model
{
    /**
     * Nama jamak bawaan Eloquent akan menjadi "lesson_progresses".
     */
    protected $table = 'lesson_progress';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => LessonProgressStatus::class,
            'completed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Lesson, $this>
     */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    /**
     * @return BelongsTo<CourseEnrollment, $this>
     */
    public function courseEnrollment(): BelongsTo
    {
        return $this->belongsTo(CourseEnrollment::class);
    }

    public function isCompleted(): bool
    {
        return $this->status->isCompleted();
    }
}
