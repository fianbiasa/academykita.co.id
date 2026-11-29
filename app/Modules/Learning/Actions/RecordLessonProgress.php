<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Actions;

use App\Modules\Learning\Enums\LessonProgressStatus;
use App\Modules\Learning\Models\CourseEnrollment;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Learning\Models\LessonProgress;

/**
 * Mencatat kemajuan peserta pada satu pelajaran.
 */
class RecordLessonProgress
{
    public function __construct(private readonly RecalculateCourseProgress $recalculate) {}

    public function handle(
        CourseEnrollment $enrollment,
        Lesson $lesson,
        ?int $positionSeconds = null,
        bool $completed = false,
    ): LessonProgress {
        $progress = LessonProgress::firstOrNew([
            'user_id' => $enrollment->user_id,
            'lesson_id' => $lesson->getKey(),
        ]);

        $progress->course_enrollment_id = $enrollment->getKey();

        if ($positionSeconds !== null) {
            $progress->last_position_seconds = $positionSeconds;

            // `seconds_watched` menyimpan titik terjauh yang pernah dicapai,
            // bukan posisi terakhir. Memundurkan video tidak boleh terbaca
            // sebagai berkurangnya materi yang sudah ditonton.
            $progress->seconds_watched = max(
                (int) $progress->seconds_watched,
                $positionSeconds,
            );
        }

        /*
         * Sekali selesai tetap selesai. Membuka ulang pelajaran untuk
         * menyegarkan ingatan tidak boleh mengembalikannya ke "sedang
         * dipelajari" — pada mode berurutan, itu akan mengunci kembali
         * seluruh pelajaran sesudahnya.
         */
        if ($completed) {
            $progress->status = LessonProgressStatus::Completed;
            $progress->completed_at ??= now();
        } elseif (! $progress->exists) {
            $progress->status = LessonProgressStatus::InProgress;
        }

        $progress->save();

        if ($enrollment->started_at === null) {
            $enrollment->update(['started_at' => now()]);
        }

        $this->recalculate->handle($enrollment);

        return $progress;
    }
}
