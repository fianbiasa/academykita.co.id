<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Enrollment\Services;

use App\Modules\Enrollment\Models\Attendance;
use App\Modules\Enrollment\Models\Enrollment;

/**
 * Rekapitulasi kehadiran.
 */
class AttendanceSummary
{
    /**
     * Persentase kehadiran seorang peserta.
     *
     * Sesi yang izinnya disetujui tidak ikut menjadi pembagi:
     * ketidakhadiran yang sah tidak boleh menurunkan persentase peserta.
     *
     * @return array{present: int, counted: int, percent: int}
     */
    public function forEnrollment(Enrollment $enrollment): array
    {
        $records = Attendance::where('enrollment_id', $enrollment->getKey())->get();

        $counted = $records->filter(fn (Attendance $a): bool => $a->status->countsTowardTotal());
        $present = $counted->filter(fn (Attendance $a): bool => $a->status->countsAsPresent());

        return [
            'present' => $present->count(),
            'counted' => $counted->count(),
            'percent' => $counted->count() === 0
                ? 0
                : (int) round($present->count() / $counted->count() * 100),
        ];
    }
}
