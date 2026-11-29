<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Enums;

enum QuestionType: string
{
    case SingleChoice = 'single_choice';
    case MultipleChoice = 'multiple_choice';
    case TrueFalse = 'true_false';
    case Essay = 'essay';

    public function label(): string
    {
        return match ($this) {
            self::SingleChoice => 'Pilihan Tunggal',
            self::MultipleChoice => 'Pilihan Jamak',
            self::TrueFalse => 'Benar/Salah',
            self::Essay => 'Esai',
        };
    }

    /**
     * Soal esai tidak dapat dinilai mesin dan menunggu penilaian mentor.
     */
    public function isAutoGradable(): bool
    {
        return $this !== self::Essay;
    }

    public function allowsMultipleAnswers(): bool
    {
        return $this === self::MultipleChoice;
    }
}
