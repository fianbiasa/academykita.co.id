<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Enums;

enum QuizType: string
{
    case PreTest = 'pre_test';
    case Quiz = 'quiz';
    case PostTest = 'post_test';

    public function label(): string
    {
        return match ($this) {
            self::PreTest => 'Pre-Test',
            self::Quiz => 'Kuis',
            self::PostTest => 'Post-Test',
        };
    }
}
