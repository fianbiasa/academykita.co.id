<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Shared\Enums;

enum LastEducation: string
{
    case Sd = 'sd';
    case Smp = 'smp';
    case SmaSmk = 'sma_smk';
    case D1 = 'd1';
    case D2 = 'd2';
    case D3 = 'd3';
    case D4S1 = 'd4_s1';
    case S2 = 's2';
    case S3 = 's3';

    public function label(): string
    {
        return match ($this) {
            self::Sd => 'SD / Sederajat',
            self::Smp => 'SMP / Sederajat',
            self::SmaSmk => 'SMA / SMK / Sederajat',
            self::D1 => 'D1',
            self::D2 => 'D2',
            self::D3 => 'D3',
            self::D4S1 => 'D4 / S1',
            self::S2 => 'S2',
            self::S3 => 'S3',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return array_reduce(
            self::cases(),
            fn (array $carry, self $case): array => $carry + [$case->value => $case->label()],
            [],
        );
    }
}
