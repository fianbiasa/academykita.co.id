<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Affiliate\Enums;

enum AffiliateStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Aktif',
            self::Suspended => 'Ditangguhkan',
        };
    }

    /**
     * Hanya afiliat aktif yang rujukannya dicatat dan komisinya tumbuh.
     * Yang ditangguhkan tetap melihat komisi lamanya dan tetap boleh
     * mencairkannya — menahan uang yang sudah menjadi haknya adalah
     * perkara lain dari menghentikan rujukan baru.
     */
    public function acceptsReferrals(): bool
    {
        return $this === self::Active;
    }
}
