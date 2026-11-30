<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Modules\Event\Enums;

enum EventRegistrationStatus: string
{
    case Registered = 'registered';
    case Confirmed = 'confirmed';
    case Attended = 'attended';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Registered => 'Terdaftar',
            self::Confirmed => 'Terkonfirmasi',
            self::Attended => 'Hadir',
            self::Cancelled => 'Dibatalkan',
        };
    }

    /**
     * Masih menempati kuota.
     *
     * Pendaftaran yang dibatalkan melepas kursinya kembali; yang sudah
     * hadir jelas tetap memakainya.
     */
    public function occupiesSeat(): bool
    {
        return $this !== self::Cancelled;
    }

    /**
     * Berhak atas e-tiket.
     */
    public function hasTicket(): bool
    {
        return $this !== self::Cancelled;
    }
}
