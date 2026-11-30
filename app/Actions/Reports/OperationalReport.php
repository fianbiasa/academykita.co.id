<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Actions\Reports;

use App\Modules\Certification\Models\Certificate;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Enrollment\Services\AttendanceSummary;
use App\Modules\Scheduling\Models\Batch;
use App\Modules\Scheduling\Models\BatchSession;
use App\Modules\Shared\Enums\UserRole;
use App\Modules\Shared\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Angka operasional: kelulusan, kehadiran, dan beban mengajar.
 *
 * Seluruh agregatnya dikumpulkan dengan kueri massal, bukan satu kueri
 * per baris. Laporan dibuka atas seluruh batch sekaligus, dan versi
 * per-baris akan menembakkan ratusan kueri untuk satu halaman.
 */
class OperationalReport
{
    public function __construct(private readonly AttendanceSummary $attendance) {}

    /**
     * Rekap per batch: peserta, kehadiran, dan sertifikat terbit.
     *
     * @return list<array<string, mixed>>
     */
    public function perBatch(int $limit = 50): array
    {
        $batches = Batch::query()
            ->with('scheme:id,name')
            ->orderByDesc('start_date')
            ->limit($limit)
            ->get();

        if ($batches->isEmpty()) {
            return [];
        }

        $batchIds = $batches->modelKeys();

        $enrollments = Enrollment::query()
            ->whereIn('batch_id', $batchIds)
            ->whereNotIn('status', [
                EnrollmentStatus::Draft->value,
                EnrollmentStatus::Cancelled->value,
                EnrollmentStatus::Refunded->value,
            ])
            ->get(['id', 'batch_id'])
            ->groupBy('batch_id');

        $summaries = $this->attendance->forEnrollments(
            array_values($enrollments->flatten()->pluck('id')->all()),
        );

        $certificates = Certificate::query()
            ->whereIn('enrollment_id', $enrollments->flatten()->pluck('id'))
            ->issued()
            ->pluck('enrollment_id')
            ->all();

        $rows = [];

        foreach ($batches as $batch) {
            $peserta = $enrollments->get($batch->getKey()) ?? collect();
            $ids = $peserta->pluck('id')->all();

            $persen = array_values(array_filter(
                array_map(
                    fn (int $id): ?int => ($summaries[$id]['counted'] ?? 0) > 0
                        ? $summaries[$id]['percent']
                        : null,
                    $ids,
                ),
                fn (?int $value): bool => $value !== null,
            ));

            $lulus = count(array_intersect($ids, $certificates));

            $rows[] = [
                'code' => $batch->code,
                'schemeName' => $batch->scheme->name,
                'startDate' => $batch->start_date->toDateString(),
                'statusLabel' => $batch->status->label(),
                'participants' => count($ids),
                /*
                 * Rata-rata kehadiran hanya menghitung peserta yang
                 * presensinya pernah direkam. Memasukkan yang belum
                 * direkam sebagai nol akan membuat batch yang presensinya
                 * belum diisi tampak seolah tak seorang pun hadir.
                 */
                'attendancePercent' => $persen === []
                    ? null
                    : (int) round(array_sum($persen) / count($persen)),
                'attendanceCounted' => count($persen),
                'certificates' => $lulus,
                'graduationPercent' => $ids === []
                    ? 0
                    : (int) round($lulus / count($ids) * 100),
            ];
        }

        return $rows;
    }

    /**
     * Beban mengajar tiap mentor.
     *
     * Dihitung dari sisi Scheduling, bukan lewat relasi pada User:
     * modul Shared tidak boleh mengimpor Scheduling, dan menambahkan
     * relasi taughtBatches() ke User akan menembus batas itu. Composition
     * root boleh menyentuh keduanya.
     *
     * @return list<array<string, mixed>>
     */
    public function mentorWorkload(): array
    {
        $mentors = User::query()
            ->where('role', UserRole::Mentor->value)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        if ($mentors->isEmpty()) {
            return [];
        }

        $ids = $mentors->modelKeys();

        $batchCounts = DB::table('batch_mentors')
            ->selectRaw('user_id, count(*) as jumlah')
            ->whereIn('user_id', $ids)
            ->groupBy('user_id')
            ->pluck('jumlah', 'user_id');

        $sessionCounts = BatchSession::query()
            ->selectRaw('mentor_id, count(*) as jumlah')
            ->whereIn('mentor_id', $ids)
            ->groupBy('mentor_id')
            ->pluck('jumlah', 'mentor_id');

        $rows = [];

        foreach ($mentors as $mentor) {
            $rows[] = [
                'name' => $mentor->name,
                'email' => $mentor->email,
                'batches' => (int) ($batchCounts[$mentor->getKey()] ?? 0),
                'sessions' => (int) ($sessionCounts[$mentor->getKey()] ?? 0),
            ];
        }

        // Yang paling banyak mengajar lebih dulu — itu yang dicari ketika
        // laporan ini dibuka.
        usort($rows, fn (array $a, array $b): int => $b['sessions'] <=> $a['sessions']);

        return $rows;
    }
}
