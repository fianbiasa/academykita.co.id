<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Learning\Enums;

/**
 * Cara peserta memperoleh akses ke sebuah kelas online.
 */
enum CourseAccessType: string
{
    /** Terbuka hanya bagi peserta yang pendaftaran batch-nya sudah lunas. */
    case EnrolledOnly = 'enrolled_only';

    /** Dapat dibeli langsung tanpa mengikuti batch. */
    case Purchasable = 'purchasable';

    case Free = 'free';

    public function label(): string
    {
        return match ($this) {
            self::EnrolledOnly => 'Peserta Batch',
            self::Purchasable => 'Dapat Dibeli',
            self::Free => 'Gratis',
        };
    }

    /**
     * Kelas gratis terbuka bagi siapa pun yang sudah masuk, tanpa tagihan
     * maupun pendaftaran batch.
     */
    public function isOpenToAnyUser(): bool
    {
        return $this === self::Free;
    }

    public function requiresPayment(): bool
    {
        return $this === self::Purchasable;
    }
}
