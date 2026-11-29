<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Enrollment\Enums;

enum AttendanceStatus: string
{
    case Present = 'present';
    case Late = 'late';
    case Absent = 'absent';
    case Excused = 'excused';

    public function label(): string
    {
        return match ($this) {
            self::Present => 'Hadir',
            self::Late => 'Terlambat',
            self::Absent => 'Tidak Hadir',
            self::Excused => 'Izin',
        };
    }

    /**
     * Dihitung hadir pada rekapitulasi.
     *
     * Terlambat tetap hadir — peserta mengikuti sesinya. Izin tidak
     * dihitung hadir, tetapi juga tidak dihitung sebagai pembagi, sehingga
     * ketidakhadiran yang sah tidak menurunkan persentase.
     */
    public function countsAsPresent(): bool
    {
        return $this === self::Present || $this === self::Late;
    }

    public function countsTowardTotal(): bool
    {
        return $this !== self::Excused;
    }
}
