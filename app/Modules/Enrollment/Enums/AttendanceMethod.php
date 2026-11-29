<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Enrollment\Enums;

enum AttendanceMethod: string
{
    /** Dicatat mentor dari daftar hadir. */
    case Manual = 'manual';

    /** Peserta memindai QR sesi. */
    case Qr = 'qr';

    /** Peserta menandai kehadirannya sendiri. */
    case SelfReported = 'self';

    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Dicatat Mentor',
            self::Qr => 'Pindai QR',
            self::SelfReported => 'Mandiri',
        };
    }
}
