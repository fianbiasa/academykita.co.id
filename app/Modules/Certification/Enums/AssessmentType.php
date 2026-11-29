<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Certification\Enums;

enum AssessmentType: string
{
    case PraAsesmen = 'pra_asesmen';
    case Asesmen = 'asesmen';
    case AsesmenUlang = 'asesmen_ulang';

    public function label(): string
    {
        return match ($this) {
            self::PraAsesmen => 'Pra-Asesmen',
            self::Asesmen => 'Asesmen',
            self::AsesmenUlang => 'Asesmen Ulang',
        };
    }

    /**
     * Pra-asesmen hanya memastikan kesiapan peserta; yang menentukan
     * kelayakan sertifikat adalah asesmen dan asesmen ulang.
     */
    public function decidesCompetency(): bool
    {
        return $this !== self::PraAsesmen;
    }
}
