<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Billing\Enums;

enum CallbackStatus: string
{
    case Received = 'received';
    case Processed = 'processed';
    case IgnoredDuplicate = 'ignored_duplicate';
    case RejectedInvalid = 'rejected_invalid';
    case AmountMismatch = 'amount_mismatch';

    public function label(): string
    {
        return match ($this) {
            self::Received => 'Diterima',
            self::Processed => 'Diproses',
            self::IgnoredDuplicate => 'Duplikat, Diabaikan',
            self::RejectedInvalid => 'Ditolak, Tidak Valid',
            self::AmountMismatch => 'Ditolak, Nominal Tidak Cocok',
        };
    }
}
