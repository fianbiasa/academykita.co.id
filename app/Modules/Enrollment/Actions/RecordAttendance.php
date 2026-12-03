<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Enrollment\Actions;

use App\Modules\Enrollment\Enums\AttendanceMethod;
use App\Modules\Enrollment\Enums\AttendanceStatus;
use App\Modules\Enrollment\Models\Attendance;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Scheduling\Models\BatchSession;
use App\Modules\Shared\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Mencatat kehadiran peserta pada satu sesi.
 */
class RecordAttendance
{
    /**
     * Pencatatan massal oleh mentor.
     *
     * @param  array<int, array{status: string, note?: string|null}>  $rows  Dikunci id pendaftaran.
     * @return int Jumlah baris yang tercatat.
     *
     * @throws ValidationException
     */
    public function bulk(BatchSession $session, array $rows, User $recorder): int
    {
        /*
         * Seluruh pendaftaran yang dikirim wajib milik batch sesi ini.
         * Tanpa pemeriksaan ini, satu id asing di dalam payload mencatatkan
         * kehadiran peserta batch lain — permintaannya sah secara bentuk,
         * dan tidak ada yang menolaknya.
         */
        $own = Enrollment::where('batch_id', $session->batch_id)->pluck('id')->all();
        $own = array_map(intval(...), $own);

        if (array_diff(array_map(intval(...), array_keys($rows)), $own) !== []) {
            throw ValidationException::withMessages([
                'attendance' => 'Ada peserta yang bukan bagian dari batch ini.',
            ]);
        }

        return DB::transaction(function () use ($session, $rows, $recorder): int {
            $tercatat = Attendance::where('batch_session_id', $session->getKey())
                ->whereIn('enrollment_id', array_map(intval(...), array_keys($rows)))
                ->get()
                ->keyBy('enrollment_id');

            foreach ($rows as $enrollmentId => $row) {
                $status = AttendanceStatus::from($row['status']);
                $sebelumnya = $tercatat->get((int) $enrollmentId);

                /*
                 * Status yang tidak diubah mentor bukan pencatatan baru.
                 *
                 * Formulir presensi mengirimkan SELURUH peserta pada
                 * setiap penyimpanan, termasuk yang tidak disentuh
                 * sama sekali. Menulis ulang semuanya sebagai `manual`
                 * menghapus jejak peserta yang sudah memindai QR-nya
                 * sendiri — dan menggeser jam hadir mereka ke jam
                 * mentor menekan Simpan. Yang tersisa di layar adalah
                 * kehadiran yang seolah tidak pernah dipindai siapa
                 * pun, persis keluhan "peserta yang sudah scan tidak
                 * terdeteksi" pada 3 Desember 2026.
                 *
                 * Mentor yang benar-benar MENGUBAH status tetap
                 * menimpanya: pengamatan langsung mengalahkan
                 * pemindaian, dan di situlah `manual` memang benar.
                 */
                $catatanSama = ($row['note'] ?? null) === $sebelumnya?->note;

                if ($sebelumnya !== null && $sebelumnya->status === $status && $catatanSama) {
                    continue;
                }

                Attendance::updateOrCreate(
                    [
                        'batch_session_id' => $session->getKey(),
                        'enrollment_id' => (int) $enrollmentId,
                    ],
                    [
                        'status' => $status,
                        'note' => $row['note'] ?? null,
                        'method' => AttendanceMethod::Manual,
                        'recorded_by' => $recorder->getKey(),
                        'checked_in_at' => $status->countsAsPresent() ? now() : null,
                    ],
                );
            }

            return count($rows);
        });
    }

    /**
     * Check-in mandiri peserta lewat pemindaian QR sesi.
     *
     * Kehadiran yang sudah dicatat mentor tidak ditimpa: catatan manual
     * adalah hasil pengamatan langsung, dan pemindaian menyusul tidak
     * boleh mengubah "terlambat" menjadi "hadir".
     */
    public function checkIn(BatchSession $session, Enrollment $enrollment): Attendance
    {
        $existing = Attendance::where('batch_session_id', $session->getKey())
            ->where('enrollment_id', $enrollment->getKey())
            ->first();

        if ($existing !== null && $existing->method === AttendanceMethod::Manual) {
            return $existing;
        }

        return Attendance::updateOrCreate(
            [
                'batch_session_id' => $session->getKey(),
                'enrollment_id' => $enrollment->getKey(),
            ],
            [
                'status' => AttendanceStatus::Present,
                'method' => AttendanceMethod::Qr,
                'checked_in_at' => now(),
            ],
        );
    }
}
