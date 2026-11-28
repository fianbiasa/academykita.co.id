<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Scheduling\Enums;

enum SessionType: string
{
    case Pembukaan = 'pembukaan';
    case Teori = 'teori';
    case Praktik = 'praktik';
    case Asesmen = 'asesmen';
    case Penutupan = 'penutupan';

    public function label(): string
    {
        return match ($this) {
            self::Pembukaan => 'Pembukaan',
            self::Teori => 'Teori',
            self::Praktik => 'Praktik',
            self::Asesmen => 'Asesmen',
            self::Penutupan => 'Penutupan',
        };
    }
}
