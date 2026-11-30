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
     * Satu kalimat yang membedakan keduanya di layar peserta.
     *
     * Bukan hiasan: perbedaan yang sebenarnya penting bagi peserta bukan
     * nama penyedianya, melainkan berapa lama uangnya diakui — seketika,
     * atau menunggu staf memeriksa bukti transfer.
     */
    public function description(): string
    {
        return match ($this) {
            self::Manual => 'Transfer ke rekening KITA, lalu unggah buktinya. Diverifikasi staf dalam 1x24 jam kerja.',
            self::Duitku => 'Virtual account, QRIS, atau e-wallet. Pembayaran diakui seketika tanpa unggah bukti.',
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
