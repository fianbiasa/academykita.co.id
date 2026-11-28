<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Scheduling\Enums;

enum BatchMentorRole: string
{
    case Lead = 'lead';
    case Assistant = 'assistant';
    case Assessor = 'assessor';

    public function label(): string
    {
        return match ($this) {
            self::Lead => 'Pengajar Utama',
            self::Assistant => 'Asisten',
            self::Assessor => 'Asesor',
        };
    }
}
