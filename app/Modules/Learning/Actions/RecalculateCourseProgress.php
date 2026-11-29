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
use App\Modules\Learning\Models\CourseModule;
use App\Modules\Learning\Models\Lesson;
use App\Modules\Learning\Models\LessonProgress;
use Illuminate\Support\Facades\DB;

/**
 * Menghitung ulang persentase progres sebuah akses kelas.
 *
 * Nilainya di-cache pada `course_enrollments.progress_percent` agar daftar
 * kelas peserta tidak perlu menghitung ulang setiap kali dibuka.
 */
class RecalculateCourseProgress
{
    public function handle(CourseEnrollment $enrollment): int
    {
        return DB::transaction(function () use ($enrollment): int {
            /*
             * Baris dikunci karena dua pelajaran yang diselesaikan nyaris
             * bersamaan sama-sama menghitung ulang. Tanpa kunci, yang
             * membaca lebih dulu dapat menulis belakangan dengan angka
             * yang sudah usang — dan bila itu terjadi tepat pada pelajaran
             * terakhir, `completed_at` tidak pernah terisi sama sekali.
             */
            $locked = CourseEnrollment::whereKey($enrollment->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $total = $this->totalLessons($locked->course_id);

            $completed = $total === 0 ? 0 : LessonProgress::query()
                ->where('course_enrollment_id', $locked->getKey())
                ->where('status', LessonProgressStatus::Completed->value)
                ->count();

            $percent = $total === 0 ? 0 : (int) floor($completed / $total * 100);

            $locked->update([
                'progress_percent' => $percent,
                /*
                 * Sekali selesai tetap selesai. Menambah pelajaran baru ke
                 * kelas akan menurunkan persentase peserta lama, dan itu
                 * tidak boleh mencabut kembali penyelesaian yang sudah
                 * terjadi — sertifikat dapat bergantung padanya.
                 */
                'completed_at' => $percent >= 100
                    ? ($locked->completed_at ?? now())
                    : $locked->completed_at,
            ]);

            $enrollment->refresh();

            return $percent;
        });
    }

    private function totalLessons(int $courseId): int
    {
        return Lesson::whereIn(
            'course_module_id',
            CourseModule::where('course_id', $courseId)->select('id'),
        )->count();
    }
}
