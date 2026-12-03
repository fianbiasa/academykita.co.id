<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Jobs;

use App\Modules\Learning\Actions\GrantCourseAccess;
use App\Modules\Learning\Models\Course;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Membuka kelas yang baru terbit bagi peserta skemanya yang sudah ada.
 *
 * Pasangan dari GrantCourseAccessForEnrollment, dari arah yang
 * berlawanan. Yang itu berjalan ketika seorang peserta diverifikasi dan
 * mencari kelas untuknya; yang ini berjalan ketika sebuah kelas terbit
 * dan mencari pesertanya. Tanpa keduanya, hanya peserta yang kebetulan
 * diverifikasi SESUDAH kelasnya terbit yang pernah melihat kelas itu.
 *
 * Di antrean, bukan di tengah permintaan staf: satu skema yang sudah
 * berjalan lama dapat memiliki ratusan pendaftaran, dan staf yang
 * menekan "Terbitkan" tidak boleh menunggu seluruhnya selesai — apalagi
 * melihat galat 500 atas kelas yang sebenarnya sudah tersimpan terbit.
 *
 * Aman dijalankan berulang: GrantCourseAccess tidak pernah menyentuh
 * akses yang sudah ada, sehingga progres belajar peserta tidak tergeser
 * oleh percobaan ulang antrean.
 */
class GrantCourseAccessForCourse implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [30, 120];

    public function __construct(private readonly int $courseId) {}

    public function handle(GrantCourseAccess $action): void
    {
        $course = Course::find($this->courseId);

        if ($course === null) {
            return;
        }

        $action->forCourse($course);
    }
}
