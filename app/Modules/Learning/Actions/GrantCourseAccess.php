<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Actions;

use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Learning\Enums\CourseAccessType;
use App\Modules\Learning\Models\Course;
use App\Modules\Learning\Models\CourseEnrollment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Membuka akses kelas online bagi peserta.
 *
 * Kelas yang diberikan adalah kelas terbit yang tertaut pada skema batch
 * yang diikuti peserta, dan bertipe akses `enrolled_only`. Kelas gratis
 * sengaja tidak ikut diberikan di sini: aksesnya terbuka bagi siapa pun,
 * dan barisnya dibuat saat peserta benar-benar mulai belajar — bukan
 * ditebar ke setiap peserta yang terverifikasi.
 */
class GrantCourseAccess
{
    /**
     * @return int Jumlah kelas yang baru dibuka pada pemanggilan ini.
     */
    public function forEnrollment(Enrollment $enrollment): int
    {
        $schemeId = $enrollment->trainingSchemeId();

        if ($schemeId === null) {
            return 0;
        }

        $courses = Course::published()
            ->where('training_scheme_id', $schemeId)
            ->where('access_type', CourseAccessType::EnrolledOnly->value)
            ->get();

        $granted = 0;

        foreach ($courses as $course) {
            if ($this->grant($course, (int) $enrollment->user_id, (int) $enrollment->getKey())) {
                $granted++;
            }
        }

        return $granted;
    }

    /**
     * Membuka satu kelas bagi SELURUH peserta skemanya.
     *
     * Arah sebaliknya dari forEnrollment(), dan tanpanya separuh
     * pasangan itu hilang. Akses hanya pernah dibuka pada detik
     * pendaftaran diverifikasi, sehingga kelas yang dibuat atau
     * diterbitkan setelah batch berjalan tidak pernah sampai ke seorang
     * pun: pesertanya sudah melewati titik itu, dan tidak ada apa pun
     * yang menengok ke belakang. Itu yang terjadi pada satu-satunya
     * kelas online di produksi sampai 3 Desember 2026.
     *
     * Pendaftaran yang dihitung adalah yang sudah benar-benar menjadi
     * peserta: terverifikasi, berjalan, atau selesai. Yang masih
     * menunggu berkas atau pembayaran belum berhak, dan akan mendapat
     * aksesnya sendiri lewat forEnrollment() begitu diverifikasi.
     *
     * Batch-nya dicapai lewat relasi, bukan dengan mengimpor Scheduling:
     * Learning tidak boleh menyentuh modul itu.
     *
     * @return int Jumlah akses yang baru dibuka pada pemanggilan ini.
     */
    public function forCourse(Course $course): int
    {
        if (! $course->is_published
            || $course->training_scheme_id === null
            || $course->access_type !== CourseAccessType::EnrolledOnly) {
            return 0;
        }

        $granted = 0;

        Enrollment::query()
            ->whereIn('status', [
                EnrollmentStatus::Verified->value,
                EnrollmentStatus::Active->value,
                EnrollmentStatus::Completed->value,
            ])
            ->whereHas(
                'batch',
                fn (Builder $batch) => $batch->where('training_scheme_id', $course->training_scheme_id),
            )
            ->chunkById(200, function (Collection $enrollments) use ($course, &$granted): void {
                foreach ($enrollments as $enrollment) {
                    if ($this->grant($course, (int) $enrollment->user_id, (int) $enrollment->getKey())) {
                        $granted++;
                    }
                }
            });

        return $granted;
    }

    /**
     * Membuka satu kelas untuk satu peserta.
     *
     * Aman dipanggil berulang. Akses yang sudah ada tidak disentuh sama
     * sekali — memperbarui masa berlakunya pun tidak — karena pekerjaan ini
     * dapat berjalan lagi saat antrean mengulang, dan progres belajar yang
     * sudah berjalan tidak boleh tergeser olehnya.
     *
     * @return bool True bila aksesnya baru dibuat.
     */
    public function grant(Course $course, int $userId, ?int $enrollmentId = null, ?int $paymentId = null): bool
    {
        $existing = CourseEnrollment::where('course_id', $course->getKey())
            ->where('user_id', $userId)
            ->exists();

        if ($existing) {
            return false;
        }

        CourseEnrollment::firstOrCreate(
            ['course_id' => $course->getKey(), 'user_id' => $userId],
            [
                'enrollment_id' => $enrollmentId,
                /*
                 * Terisi hanya pada kelas yang dibeli langsung. Dari sinilah
                 * staf menelusuri "kelas ini dibuka karena tagihan mana",
                 * dan tanpa penanda itu akses hasil pembelian tidak dapat
                 * dibedakan dari akses hadiah yang diberikan manual.
                 */
                'payment_id' => $paymentId,
                'progress_percent' => 0,
                'access_expires_at' => $course->access_duration_days === null
                    ? null
                    : now()->addDays((int) $course->access_duration_days),
            ],
        );

        return true;
    }
}
