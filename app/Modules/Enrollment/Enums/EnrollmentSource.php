<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Enrollment\Enums;

enum EnrollmentSource: string
{
    case Public = 'public';
    case Corporate = 'corporate';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Public => 'Pendaftaran Mandiri',
            self::Corporate => 'Korporat',
            self::Manual => 'Didaftarkan Staf',
        };
    }
}
