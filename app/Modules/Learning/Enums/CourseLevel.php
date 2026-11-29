<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Enums;

enum CourseLevel: string
{
    case Dasar = 'dasar';
    case Menengah = 'menengah';
    case Lanjut = 'lanjut';

    public function label(): string
    {
        return match ($this) {
            self::Dasar => 'Dasar',
            self::Menengah => 'Menengah',
            self::Lanjut => 'Lanjut',
        };
    }
}
