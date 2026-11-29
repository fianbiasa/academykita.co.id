<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Certification\Enums;

enum CertificateIssuer: string
{
    case Kita = 'kita';
    case Lsp = 'lsp';
    case Kemnaker = 'kemnaker';
    case Migas = 'migas';

    public function label(): string
    {
        return match ($this) {
            self::Kita => 'KITA',
            self::Lsp => 'LSP Mitra',
            self::Kemnaker => 'Kemnaker RI',
            self::Migas => 'Kementerian ESDM (Migas)',
        };
    }
}
