<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Services;

use App\Modules\Learning\Enums\LessonProgressStatus;
use App\Modules\Learning\Models\Course;
use App\Modules\Learning\Models\CourseEnrollment;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Learning\Models\LessonProgress;
use App\Modules\Shared\Models\User;

/**
 * Siapa boleh membuka apa di dalam sebuah kelas.
 *
 * Tiga aturan bertingkat: akses ke kelasnya, lalu — pada kelas bermode
 * berurutan — urutan pelajarannya, dan pelajaran pratinjau yang menembus
 * keduanya karena memang alat pemasaran.
 */
class CourseAccess
{
    public function enrollmentFor(?User $user, Course $course): ?CourseEnrollment
    {
        if ($user === null) {
            return null;
        }

        return CourseEnrollment::where('course_id', $course->getKey())
            ->where('user_id', $user->getKey())
            ->first();
    }

    public function canViewCourse(?User $user, Course $course): bool
    {
        if (! $course->is_published) {
            return false;
        }

        if ($course->access_type->isOpenToAnyUser()) {
            return $user !== null;
        }

        $enrollment = $this->enrollmentFor($user, $course);

        return $enrollment !== null && ! $enrollment->hasExpired();
    }

    public function canViewLesson(?User $user, Lesson $lesson): bool
    {
        $course = $lesson->module?->course;

        if ($course === null || ! $course->is_published) {
            return false;
        }

        // Pelajaran pratinjau terbuka bagi siapa pun, termasuk tamu.
        if ($lesson->is_preview) {
            return true;
        }

        if (! $this->canViewCourse($user, $course)) {
            return false;
        }

        if (! $course->requires_sequential) {
            return true;
        }

        return ! in_array($lesson->getKey(), $this->lockedLessonIds($user, $course), true);
    }

    /**
     * Pelajaran yang masih terkunci pada kelas bermode berurutan.
     *
     * Terbuka sampai pelajaran pertama yang belum selesai — itu yang sedang
     * dikerjakan — dan terkunci sesudahnya.
     *
     * @return list<int>
     */
    public function lockedLessonIds(?User $user, Course $course): array
    {
        if (! $course->requires_sequential) {
            return [];
        }

        $ordered = array_values(array_map(
            intval(...),
            $course->lessons()->pluck('lessons.id')->all(),
        ));

        $completed = $user === null ? [] : LessonProgress::query()
            ->where('user_id', $user->getKey())
            ->whereIn('lesson_id', $ordered)
            ->where('status', LessonProgressStatus::Completed->value)
            ->pluck('lesson_id')
            ->all();

        $completed = array_map(intval(...), $completed);
        $locked = [];
        $reachedOpenLesson = false;

        foreach ($ordered as $lessonId) {
            if (in_array($lessonId, $completed, true)) {
                continue;
            }

            if (! $reachedOpenLesson) {
                $reachedOpenLesson = true;

                continue;
            }

            $locked[] = $lessonId;
        }

        return $locked;
    }
}
