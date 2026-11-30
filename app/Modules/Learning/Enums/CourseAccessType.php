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

    /**
     * Label yang terbaca pengunjung, diambil dari kamus dwibahasa.
     *
     * Kunci daunnya adalah nilai enum ini sendiri, sehingga sebuah case
     * baru hanya perlu ditambahkan di satu tempat — bukan di sini dan di
     * berkas lang, di mana yang kedua mudah tertinggal.
     */
    public function label(): string
    {
        return __('ui.enums.course_access_type.'.$this->value);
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
