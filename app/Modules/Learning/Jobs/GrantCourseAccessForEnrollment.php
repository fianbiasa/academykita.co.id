<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Jobs;

use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Learning\Actions\GrantCourseAccess;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Membuka akses kelas setelah pendaftaran diverifikasi.
 *
 * Dijalankan di antrean dengan sengaja. Verifikasi dilakukan staf lewat
 * satu permintaan HTTP, dan status pendaftaran sudah tersimpan sebelum
 * pekerjaan ini berjalan. Bila pembukaan akses dikerjakan langsung di
 * sana lalu gagal, staf melihat galat 500 atas pendaftaran yang
 * sebenarnya sudah terverifikasi — dan percobaan ulangnya ditolak karena
 * status itu tidak bisa diverifikasi dua kali.
 */
class GrantCourseAccessForEnrollment implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [30, 120];

    public function __construct(private readonly int $enrollmentId) {}

    public function handle(GrantCourseAccess $action): void
    {
        $enrollment = Enrollment::with('batch')->find($this->enrollmentId);

        if ($enrollment === null) {
            return;
        }

        $action->forEnrollment($enrollment);
    }
}
