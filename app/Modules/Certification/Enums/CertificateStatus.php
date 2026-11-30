<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Certification\Enums;

enum CertificateStatus: string
{
    case Draft = 'draft';
    case Issued = 'issued';
    case Revoked = 'revoked';
    case Expired = 'expired';

    /**
     * Label yang terbaca pengunjung, diambil dari kamus dwibahasa.
     *
     * Kunci daunnya adalah nilai enum ini sendiri, sehingga sebuah case
     * baru hanya perlu ditambahkan di satu tempat — bukan di sini dan di
     * berkas lang, di mana yang kedua mudah tertinggal.
     */
    public function label(): string
    {
        return __('ui.enums.certificate_status.'.$this->value);
    }

    /**
     * Berlaku di mata publik. Sertifikat yang dicabut maupun kedaluwarsa
     * tetap dapat ditemukan lewat verifikasi — justru itu gunanya — tetapi
     * dinyatakan tidak berlaku.
     */
    public function isValid(): bool
    {
        return $this === self::Issued;
    }
}
