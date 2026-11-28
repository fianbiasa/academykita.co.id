<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Enums;

enum PaymentProvider: string
{
    case Manual = 'manual';
    case Duitku = 'duitku';

    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Transfer Manual',
            self::Duitku => 'Pembayaran Online',
        };
    }

    /**
     * Pembayaran manual butuh verifikasi staf; gateway terverifikasi sendiri
     * lewat callback.
     */
    public function requiresManualVerification(): bool
    {
        return $this === self::Manual;
    }
}
