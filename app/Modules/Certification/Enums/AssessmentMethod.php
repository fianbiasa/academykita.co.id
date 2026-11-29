<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Certification\Enums;

enum AssessmentMethod: string
{
    case TatapMuka = 'tatap_muka';

    /** Sertifikasi Jarak Jauh — asesmen daring tanpa kertas. */
    case Sjj = 'sjj';

    public function label(): string
    {
        return match ($this) {
            self::TatapMuka => 'Tatap Muka',
            self::Sjj => 'Sertifikasi Jarak Jauh',
        };
    }
}
