<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Certification\Enums;

enum CertificateType: string
{
    case Pelatihan = 'pelatihan';
    case Kompetensi = 'kompetensi';

    public function label(): string
    {
        return match ($this) {
            self::Pelatihan => 'Sertifikat Pelatihan',
            self::Kompetensi => 'Sertifikat Kompetensi',
        };
    }

    /**
     * Sertifikat kompetensi menuntut hasil asesmen "kompeten"; sertifikat
     * pelatihan cukup kehadiran dan penyelesaian materi.
     */
    public function requiresAssessment(): bool
    {
        return $this === self::Kompetensi;
    }
}
