<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Catalog\Enums;

enum CertificationBody: string
{
    case Bnsp = 'bnsp';
    case Kemnaker = 'kemnaker';
    case Migas = 'migas';
    case Internal = 'internal';

    public function label(): string
    {
        return match ($this) {
            self::Bnsp => 'BNSP',
            self::Kemnaker => 'Kemnaker RI',
            self::Migas => 'Kementerian ESDM (Migas)',
            self::Internal => 'Sertifikat KITA',
        };
    }
}
