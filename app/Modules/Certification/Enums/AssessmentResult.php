<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Certification\Enums;

enum AssessmentResult: string
{
    case Pending = 'pending';
    case Kompeten = 'kompeten';
    case BelumKompeten = 'belum_kompeten';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Asesmen',
            self::Kompeten => 'Kompeten',
            self::BelumKompeten => 'Belum Kompeten',
        };
    }

    /**
     * Hanya hasil "kompeten" yang melayakkan penerbitan sertifikat
     * kompetensi.
     */
    public function isCompetent(): bool
    {
        return $this === self::Kompeten;
    }

    public function isDecided(): bool
    {
        return $this !== self::Pending;
    }
}
