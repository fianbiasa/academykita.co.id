<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Certification\Services;

use App\Modules\Certification\Enums\CertificateType;

/**
 * Syarat terbitnya sebuah sertifikat.
 *
 * Fakta-faktanya diserahkan pemanggil, bukan dikumpulkan di sini:
 * kehadiran ada di modul Enrollment dan penyelesaian kelas online ada di
 * Learning, dan Certification tidak boleh mengimpor keduanya. Yang tinggal
 * di sini adalah aturannya — satu tempat, dapat diuji tanpa basis data.
 */
class CertificateEligibility
{
    public const MINIMUM_ATTENDANCE_SETTING = 'certificate.minimum_attendance';

    public const DEFAULT_MINIMUM_ATTENDANCE = 80;

    /**
     * Alasan sebuah sertifikat belum boleh terbit.
     *
     * Daftar kosong berarti layak. Mengembalikan alasannya, bukan sekadar
     * benar/salah, supaya staf tahu apa yang kurang tanpa menebak.
     *
     * @param  int  $sessionCount  jumlah sesi pada batch-nya
     * @param  int  $attendanceCounted  sesi yang diperhitungkan bagi peserta ini
     * @return list<string>
     */
    public function blockers(
        CertificateType $type,
        bool $isVerified,
        bool $isCompetent,
        int $sessionCount,
        int $attendanceCounted,
        int $attendancePercent,
        bool $hasOnlineCourse,
        bool $onlineCourseCompleted,
    ): array {
        $blockers = [];

        if (! $isVerified) {
            $blockers[] = 'Pendaftaran belum diverifikasi.';
        }

        if ($type->requiresAssessment() && ! $isCompetent) {
            $blockers[] = 'Belum ada asesmen dengan hasil kompeten.';
        }

        /*
         * Batch tanpa sesi sama sekali — kelas yang jadwalnya belum dipecah
         * menjadi pertemuan — tidak diukur kehadirannya. Memeriksanya tetap
         * akan menghasilkan 0% dan menghalangi seluruh pesertanya tanpa ada
         * yang bisa diperbaiki staf.
         */
        if ($sessionCount > 0) {
            if ($attendanceCounted === 0) {
                $blockers[] = 'Presensi peserta ini belum direkam sama sekali.';
            } else {
                $minimum = $this->minimumAttendance();

                if ($attendancePercent < $minimum) {
                    $blockers[] = "Kehadiran {$attendancePercent}%, minimum {$minimum}%.";
                }
            }
        }

        if ($hasOnlineCourse && ! $onlineCourseCompleted) {
            $blockers[] = 'Kelas online yang menyertai belum diselesaikan.';
        }

        return $blockers;
    }

    public function minimumAttendance(): int
    {
        $value = setting(self::MINIMUM_ATTENDANCE_SETTING);

        return is_numeric($value) ? (int) $value : self::DEFAULT_MINIMUM_ATTENDANCE;
    }
}
