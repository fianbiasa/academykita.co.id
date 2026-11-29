<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Listeners;

use App\Modules\Enrollment\Events\EnrollmentVerified;
use App\Modules\Learning\Jobs\GrantCourseAccessForEnrollment;

/**
 * Learning mendengarkan Enrollment, bukan sebaliknya.
 *
 * Arah ini menjaga Enrollment tetap tidak tahu apa pun soal kelas online:
 * menambah konsekuensi baru atas verifikasi tidak menyentuh modul itu.
 */
class GrantCourseAccessOnVerification
{
    public function handle(EnrollmentVerified $event): void
    {
        GrantCourseAccessForEnrollment::dispatch($event->enrollment->getKey());
    }
}
