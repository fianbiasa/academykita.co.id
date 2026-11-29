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

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Issued => 'Terbit',
            self::Revoked => 'Dicabut',
            self::Expired => 'Kedaluwarsa',
        };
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
