<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Affiliate\Enums;

enum PayoutStatus: string
{
    case Requested = 'requested';
    case Approved = 'approved';
    case Paid = 'paid';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Requested => 'Diajukan',
            self::Approved => 'Disetujui',
            self::Paid => 'Sudah Ditransfer',
            self::Rejected => 'Ditolak',
        };
    }

    /**
     * Selama belum ditransfer, komisi di dalamnya masih dapat dilepas
     * kembali menjadi saldo siap cair.
     */
    public function isOpen(): bool
    {
        return $this === self::Requested || $this === self::Approved;
    }
}
