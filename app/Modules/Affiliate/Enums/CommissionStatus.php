<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Affiliate\Enums;

enum CommissionStatus: string
{
    case Pending = 'pending';
    case Matured = 'matured';
    case Paid = 'paid';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Masa Tahan',
            self::Matured => 'Siap Cair',
            self::Paid => 'Sudah Dibayar',
            self::Cancelled => 'Dibatalkan',
        };
    }

    /**
     * Komisi yang masih bisa gugur bila transaksinya dibatalkan atau
     * dananya dikembalikan. Setelah matang, pembatalannya menjadi
     * keputusan manusia — bukan konsekuensi otomatis.
     */
    public function isReversible(): bool
    {
        return $this === self::Pending;
    }

    public function isWithdrawable(): bool
    {
        return $this === self::Matured;
    }
}
