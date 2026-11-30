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
use Illuminate\Support\Collection;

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

        return $this->summarise($records);
    }

    /**
     * Rekap untuk banyak pendaftaran sekaligus, dalam satu kueri.
     *
     * Halaman yang menampilkan satu batch penuh memanggil ini, bukan
     * forEnrollment() di dalam perulangan: satu batch berisi 20-40 peserta,
     * dan versi per-peserta berarti sebanyak itu pula kueri untuk satu
     * pembukaan halaman.
     *
     * @param  list<int|string>  $enrollmentIds
     * @return array<int|string, array{present: int, counted: int, percent: int}>
     */
    public function forEnrollments(array $enrollmentIds): array
    {
        if ($enrollmentIds === []) {
            return [];
        }

        $grouped = Attendance::whereIn('enrollment_id', $enrollmentIds)
            ->get()
            ->groupBy('enrollment_id');

        $summaries = [];

        foreach ($enrollmentIds as $id) {
            $summaries[$id] = $this->summarise($grouped->get($id) ?? collect());
        }

        return $summaries;
    }

    /**
     * @param  Collection<int, Attendance>  $records
     * @return array{present: int, counted: int, percent: int}
     */
    private function summarise(Collection $records): array
    {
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
